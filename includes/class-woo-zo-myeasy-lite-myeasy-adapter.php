<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Communicate with the Easy Mail Shipping SOAP API.
 */
class Woo_Zo_Myeasy_Lite_Myeasy_Adapter
{
    protected $options;
    protected $pdf_manager;

    /**
     * Store the plugin services required by the carrier adapter.
     */
    public function __construct($options, $pdf_manager)
    {
        $this->options = $options;
        $this->pdf_manager = $pdf_manager;
    }

    /**
     * Return the Easy Mail WSDL URL for the configured environment.
     */
    protected function get_wsdl_url()
    {
        return 'development' === $this->options->get('environment', 'production')
            ? 'https://webservices.easy-mail.gr/WcfShippingDok/Shipping.svc?WSDL'
            : 'https://webservices.easy-mail.gr/WcfShippingSSL/Shipping.svc?WSDL';
    }

    /**
     * Validate the PHP runtime and required Easy Mail credentials.
     */
    protected function get_configuration_error()
    {
        if (!extension_loaded('soap')) {
            return __('The PHP SOAP extension is required to communicate with Easy Mail.', 'woo-zo-myeasy-lite');
        }

        foreach (array('api_username', 'api_password') as $key) {
            if ('' === trim((string) $this->options->get($key))) {
                return __('Easy Mail credentials are not configured yet.', 'woo-zo-myeasy-lite');
            }
        }

        return '';
    }

    /**
     * Create a SOAP client for the configured Easy Mail environment.
     */
    protected function create_client()
    {
        return new SoapClient(
            $this->get_wsdl_url(),
            array(
                'cache_wsdl'         => WSDL_CACHE_NONE,
                'connection_timeout' => 30,
                'exceptions'         => true,
                'trace'              => defined('WP_DEBUG') && WP_DEBUG,
            )
        );
    }

    /**
     * Return the credentials structure required by Easy Mail operations.
     */
    protected function get_credentials()
    {
        return array(
            'Password' => (string) $this->options->get('api_password'),
            'UserName' => (string) $this->options->get('api_username'),
        );
    }

    /**
     * Invoke one SOAP operation and normalize transport failures.
     */
    protected function call($method, array $parameters)
    {
        $configuration_error = $this->get_configuration_error();
        if ('' !== $configuration_error) {
            return array('success' => false, 'message' => $configuration_error);
        }

        try {
            return array(
                'success'  => true,
                'response' => $this->create_client()->{$method}($parameters),
            );
        } catch (Throwable $error) {
            return array(
                'success' => false,
                'message' => sprintf(
                    /* translators: %s: SOAP transport error returned while contacting Easy Mail. */
                    __('Easy Mail communication failed: %s', 'woo-zo-myeasy-lite'),
                    sanitize_text_field($error->getMessage())
                ),
            );
        }
    }

    /**
     * Find the first matching property in a nested SOAP response.
     */
    protected function find_property($value, $property, $depth = 0)
    {
        if ($depth > 10) {
            return null;
        }

        if (is_object($value)) {
            if (isset($value->{$property})) {
                return $value->{$property};
            }
            $value = get_object_vars($value);
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $found = $this->find_property($item, $property, $depth + 1);
                if (null !== $found) {
                    return $found;
                }
            }
        }

        return null;
    }

    /**
     * Collect every matching scalar property from a nested SOAP response.
     */
    protected function collect_properties($value, $property, &$results, $depth = 0)
    {
        if ($depth > 10) {
            return;
        }

        if (is_object($value)) {
            if (isset($value->{$property}) && !is_array($value->{$property}) && !is_object($value->{$property})) {
                $results[] = $value->{$property};
            }
            $value = get_object_vars($value);
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $this->collect_properties($item, $property, $results, $depth + 1);
            }
        }
    }

    /**
     * Collect checkpoint records from any valid WCF list shape.
     */
    protected function collect_checkpoints($value, &$checkpoints, $depth = 0)
    {
        if ($depth > 10) {
            return;
        }

        if (is_object($value)) {
            $value = get_object_vars($value);
        }

        if (!is_array($value)) {
            return;
        }

        if (isset($value['Checkpoint']) || isset($value['Code']) || isset($value['CheckpointDate'])) {
            $checkpoints[] = $value;

            return;
        }

        foreach ($value as $item) {
            $this->collect_checkpoints($item, $checkpoints, $depth + 1);
        }
    }

    /**
     * Return a readable carrier message from heterogeneous SOAP result shapes.
     */
    protected function get_response_message($value, $fallback)
    {
        $messages = array();
        foreach (array('Message', 'string') as $property) {
            $this->collect_properties($value, $property, $messages);
        }
        $messages = array_values(array_unique(array_filter(array_map('sanitize_text_field', $messages))));

        return !empty($messages) ? implode(' ', $messages) : $fallback;
    }

    /**
     * Limit plain text without splitting multibyte characters.
     */
    protected function truncate_text($value, $length)
    {
        $value = trim(wp_strip_all_tags((string) $value));

        return function_exists('mb_substr') ? mb_substr($value, 0, $length) : substr($value, 0, $length);
    }

    /**
     * Normalize an Easy Mail numeric shipment reference.
     */
    protected function normalize_reference($reference)
    {
        return substr(preg_replace('/[^0-9]/', '', (string) $reference), 0, 50);
    }

    /**
     * Resolve a readable consignee area from WooCommerce's country/state codes.
     */
    protected function get_consignee_area($order, $city)
    {
        $country = $order->get_shipping_country() ?: $order->get_billing_country();
        $state = $order->get_shipping_state() ?: $order->get_billing_state();

        if ('' !== $country && '' !== $state && function_exists('WC') && WC()->countries) {
            $states = WC()->countries->get_states($country);
            if (is_array($states) && isset($states[$state])) {
                return $states[$state];
            }
        }

        return '' !== trim((string) $state) ? $state : $city;
    }

    /**
     * Build the documented ClsVoucher structure from a WooCommerce order.
     */
    protected function build_voucher($order_id)
    {
        $order = wc_get_order($order_id);
        if (!$order instanceof WC_Order) {
            return array('success' => false, 'message' => __('The order could not be loaded.', 'woo-zo-myeasy-lite'));
        }

        $repository = new Woo_Zo_Myeasy_Lite_Repository();
        $row = $repository->ensure_order_row($order_id);
        $first_name = $order->get_shipping_first_name() ?: $order->get_billing_first_name();
        $last_name = $order->get_shipping_last_name() ?: $order->get_billing_last_name();
        $address_1 = $order->get_shipping_address_1() ?: $order->get_billing_address_1();
        $address_2 = $order->get_shipping_address_2() ?: $order->get_billing_address_2();
        $city = $order->get_shipping_city() ?: $order->get_billing_city();
        $area = $this->get_consignee_area($order, $city);
        $postcode = $order->get_shipping_postcode() ?: $order->get_billing_postcode();
        $phone = method_exists($order, 'get_shipping_phone') ? $order->get_shipping_phone() : '';
        $phone = $phone ?: $order->get_billing_phone();
        $name = trim($last_name . ' ' . $first_name);
        $address = trim($address_1 . ' ' . $address_2);

        if ('' === $name || '' === $address || '' === $city || '' === $postcode || '' === trim((string) $phone)) {
            return array(
                'success' => false,
                'message' => __('The order is missing recipient name, address, city, postcode, or telephone.', 'woo-zo-myeasy-lite'),
            );
        }

        $comment = trim((string) $row['comment']);
        if ((int) $this->options->get('add_order_id', 0)) {
            $comment = '#' . $order->get_order_number() . ' - ' . $comment;
        }

        return array(
            'success' => true,
            'voucher' => array(
                'COD_Cash'             => !empty($row['cod']) ? round(max(0, (float) $order->get_total()), 2) : 0,
                'COD_Cheques'          => 0,
                'CollectMoney'         => 0,
                'Collected'            => 0,
                'ConsigneeAddress'     => $this->truncate_text($address, 100),
                'ConsigneeArea'        => $this->truncate_text($area, 50),
                'ConsigneeCity'        => $this->truncate_text($city, 50),
                'ConsigneeEMail'       => sanitize_email($order->get_billing_email()),
                'ConsigneeName'        => $this->truncate_text($name, 70),
                'ConsigneePhone1'      => $this->truncate_text($phone, 50),
                'ConsigneePhone2'      => $this->truncate_text($order->get_billing_phone(), 50),
                'ConsigneePhone3'      => '',
                'ConsigneePostalCode'  => $this->truncate_text($postcode, 12),
                'ConsigneeVat'         => '',
                'CreateReturnNumber'   => 0,
                'CustomerID'           => 0,
                'DeliveryEarly'        => 0,
                'DeliveryFromTime'     => '',
                'DeliverySaturday'     => !empty($row['sat']) ? 1 : 0,
                'DeliverySunday'       => 0,
                'DeliveryToTime'       => '',
                'Insurance'            => 0,
                'ItemID1'              => $this->truncate_text($order->get_order_number(), 50),
                'ItemID2'              => '',
                'ItemID3'              => '',
                'MasterShipmentNumber' => 0,
                'PickUpDeclaration'    => 0,
                'PickUpProtocol'       => 0,
                'PickUpTimeFrom'       => '',
                'PickUpTimeTo'         => '',
                'Piecies'              => min(150, max(1, (int) $row['parcels'])),
                'PreferredPicUpDate'   => '',
                'ReturnDocumentary'    => 0,
                'ReturnItemID'         => '',
                'ReturnShipmentNumber' => 0,
                'SameDay'              => 0,
                'ShipmentNotes'        => $this->truncate_text($comment, 100),
                'ShipmentNumber'       => 0,
                'SubmitDocumentary'    => 0,
                'Weight'               => round(max(0.01, (float) $row['weight']), 2),
            ),
        );
    }

    /**
     * Create an Easy Mail shipment and return its master and child vouchers.
     */
    public function create_shipment($order_id)
    {
        $payload = $this->build_voucher($order_id);
        if (empty($payload['success'])) {
            return $payload;
        }

        $called = $this->call(
            'InsertVoucher',
            array('Voucher' => $payload['voucher'], 'Credential' => $this->get_credentials())
        );
        if (empty($called['success'])) {
            return $called;
        }

        $result = $this->find_property($called['response'], 'InsertVoucherResult');
        if (!$result || empty($result->Result)) {
            return array(
                'success' => false,
                'message' => $this->get_response_message(
                    $result ?: $called['response'],
                    __('Easy Mail did not create the voucher.', 'woo-zo-myeasy-lite')
                ),
            );
        }

        $main_reference = $this->normalize_reference($this->find_property($result, 'ShipmentNumber'));
        if ('' === $main_reference) {
            return array('success' => false, 'message' => __('Easy Mail did not return a voucher number.', 'woo-zo-myeasy-lite'));
        }

        $all_references = array();
        $this->collect_properties($result, 'ShipmentNumber', $all_references);
        $all_references = array_values(array_unique(array_filter(array_map(array($this, 'normalize_reference'), $all_references))));
        $child_references = array_values(array_diff($all_references, array($main_reference)));

        return array(
            'success'   => true,
            'reference' => $main_reference,
            'vouchers'  => $child_references,
            'message'   => __('Voucher created successfully.', 'woo-zo-myeasy-lite'),
        );
    }

    /**
     * Normalize raw or base64-encoded SOAP PDF data.
     */
    protected function normalize_pdf_binary($value)
    {
        if (!is_string($value) || '' === $value) {
            return '';
        }
        if (0 === strpos($value, '%PDF')) {
            return $value;
        }

        $decoded = base64_decode($value, true);

        return is_string($decoded) && 0 === strpos($decoded, '%PDF') ? $decoded : '';
    }

    /**
     * Save one or more PDF documents and merge them when necessary.
     */
    protected function save_pdf_documents(array $documents, $reference)
    {
        $paths = array();
        $last_saved = false;
        foreach ($documents as $index => $document) {
            $binary = $this->normalize_pdf_binary($document);
            if ('' === $binary) {
                continue;
            }
            $last_saved = $this->pdf_manager->save_pdf(
                'myeasy-lite-' . $reference . '-' . gmdate('YmdHis') . '-' . ($index + 1) . '.pdf',
                $binary
            );
            if ($last_saved) {
                $paths[] = $last_saved['path'];
            }
        }

        if (1 === count($paths)) {
            $last_saved['success'] = true;

            return $last_saved;
        }

        if (count($paths) > 1 && method_exists($this->pdf_manager, 'merge_pdfs')) {
            $merged = $this->pdf_manager->merge_pdfs(
                $paths,
                'myeasy-lite-' . $reference . '-' . gmdate('YmdHis') . '-merged.pdf'
            );
            if ($merged) {
                $merged['success'] = true;

                return $merged;
            }
        }

        return array('success' => false, 'message' => __('Easy Mail returned invalid PDF data.', 'woo-zo-myeasy-lite'));
    }

    /**
     * Validate a print response and append its PDF document.
     */
    protected function append_print_document($response, $result_property, array &$documents)
    {
        $result = $this->find_property($response, $result_property);
        if (!$result || empty($result->Result)) {
            return array(
                'success' => false,
                'message' => $this->get_response_message(
                    $result ?: $response,
                    __('Easy Mail could not generate the voucher PDF.', 'woo-zo-myeasy-lite')
                ),
            );
        }

        $document = $this->find_property($result, 'Document');
        if (!is_string($document) || '' === $document) {
            return array(
                'success' => false,
                'message' => $this->get_response_message(
                    $result,
                    __('Easy Mail did not return a printable voucher PDF.', 'woo-zo-myeasy-lite')
                ),
            );
        }

        $documents[] = $document;

        return array('success' => true);
    }

    /**
     * Download a carrier PDF for one or more voucher references.
     */
    public function print_voucher($reference)
    {
        $references = is_array($reference) ? $reference : array($reference);
        $references = array_values(array_unique(array_filter(array_map(array($this, 'normalize_reference'), $references))));
        if (empty($references)) {
            return array('success' => false, 'message' => __('There is no voucher to print.', 'woo-zo-myeasy-lite'));
        }

        $format = sanitize_key((string) $this->options->get('print_template', 'a4'));
        $documents = array();
        if ('a4' === $format) {
            $called = $this->call(
                'GetVouchersPdf',
                array(
                    'ListShipmentNumbers' => array('decimal' => 1 === count($references) ? $references[0] : $references),
                    'Margin_Left'          => 0,
                    'Margin_Top'           => 0,
                    'Credential'           => $this->get_credentials(),
                )
            );
            if (empty($called['success'])) {
                return $called;
            }
            $validated = $this->append_print_document($called['response'], 'GetVouchersPdfResult', $documents);
            if (empty($validated['success'])) {
                return $validated;
            }
        } elseif ('a6' === $format) {
            foreach ($references as $shipment_number) {
                $called = $this->call(
                    'GetVoucherPDFA6Margins',
                    array('dNumber' => $shipment_number, 'ClsCredential' => $this->get_credentials())
                );
                if (empty($called['success'])) {
                    return $called;
                }
                $validated = $this->append_print_document(
                    $called['response'],
                    'GetVoucherPDFA6MarginsResult',
                    $documents
                );
                if (empty($validated['success'])) {
                    return $validated;
                }
            }
        } else {
            foreach ($references as $shipment_number) {
                $called = $this->call(
                    'GetVoucherPDFMargins',
                    array('dNumber' => $shipment_number, 'ClsCredential' => $this->get_credentials())
                );
                if (empty($called['success'])) {
                    return $called;
                }
                $validated = $this->append_print_document(
                    $called['response'],
                    'GetVoucherPDFMarginsResult',
                    $documents
                );
                if (empty($validated['success'])) {
                    return $validated;
                }
            }
        }

        return $this->save_pdf_documents($documents, $references[0]);
    }

    /**
     * Cancel every supplied Easy Mail voucher remotely.
     */
    public function cancel_shipment($reference)
    {
        $references = is_array($reference) ? $reference : array($reference);
        $references = array_values(array_unique(array_filter(array_map(array($this, 'normalize_reference'), $references))));
        if (empty($references)) {
            return array('success' => false, 'message' => __('There is no voucher to cancel.', 'woo-zo-myeasy-lite'));
        }

        foreach ($references as $index => $shipment_number) {
            $called = $this->call(
                'CancelVoucher',
                array('ShipmentNumber' => $shipment_number, 'Credential' => $this->get_credentials())
            );
            if (empty($called['success'])) {
                if (0 === $index) {
                    return $called;
                }

                continue;
            }
            $result = $this->find_property($called['response'], 'CancelVoucherResult');
            if (!$result || empty($result->Result) || empty($result->Canceled)) {
                if (0 === $index) {
                    return array(
                        'success' => false,
                        'message' => $this->get_response_message(
                            $result ?: $called['response'],
                            __('Easy Mail could not cancel the voucher.', 'woo-zo-myeasy-lite')
                        ),
                    );
                }
            }
        }

        return array('success' => true, 'message' => __('Voucher canceled successfully.', 'woo-zo-myeasy-lite'));
    }

    /**
     * Retrieve and normalize Easy Mail checkpoint history.
     */
    public function track_shipment($reference)
    {
        $reference = $this->normalize_reference($reference);
        if ('' === $reference) {
            return array('success' => false, 'message' => __('There is no voucher to track.', 'woo-zo-myeasy-lite'));
        }

        $called = $this->call(
            'GetVoucherTracking',
            array('ShipmentNumber' => $reference, 'Credential' => $this->get_credentials())
        );
        if (empty($called['success'])) {
            return $called;
        }

        $result = $this->find_property($called['response'], 'GetVoucherTrackingResult');
        if (!$result || empty($result->Result)) {
            return array(
                'success' => false,
                'message' => $this->get_response_message(
                    $result ?: $called['response'],
                    __('Easy Mail did not return tracking data for this voucher.', 'woo-zo-myeasy-lite')
                ),
            );
        }

        $checkpoints = array();
        $this->collect_checkpoints($this->find_property($result, 'VoucherCheckpoints'), $checkpoints);
        if (empty($checkpoints)) {
            return array(
                'success' => false,
                'message' => $this->get_response_message(
                    $result,
                    __('Easy Mail did not return tracking checkpoints for this voucher.', 'woo-zo-myeasy-lite')
                ),
            );
        }

        $history = array();
        $delivered = false;
        foreach ($checkpoints as $checkpoint) {
            $code = sanitize_text_field((string) ($checkpoint['Code'] ?? ''));
            $description = sanitize_text_field((string) ($checkpoint['Checkpoint'] ?? ''));
            $date = sanitize_text_field((string) ($checkpoint['CheckpointDate'] ?? ''));
            $history[] = trim(implode(' - ', array_filter(array($date, $code, $description))));
            if ('017.000' === $code) {
                $delivered = true;
            }
        }

        $latest = end($checkpoints);
        $status = sanitize_text_field((string) ($latest['Checkpoint'] ?? ''));
        if ('' === $status) {
            $status = $this->get_response_message($result, __('Tracking updated.', 'woo-zo-myeasy-lite'));
        }

        return array(
            'success'   => true,
            'status'    => $status,
            'history'   => implode(' | ', array_filter($history)),
            'delivered' => $delivered,
            'message'   => $status,
        );
    }
}
