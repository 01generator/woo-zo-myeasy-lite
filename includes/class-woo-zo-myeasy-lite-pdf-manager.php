<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manage generated PDFs stored in the WordPress uploads directory.
 */
class Woo_Zo_Myeasy_Lite_Pdf_Manager
{
    /**
     * Detect the preferred merge orientation from the first page size.
     */
    protected function get_pdf_orientation($path)
    {
        if (!class_exists('\\setasign\\Fpdi\\Fpdi') || !is_readable($path)) {
            return 'vertical';
        }

        try {
            $fpdi = new \setasign\Fpdi\Fpdi();
            $fpdi->setSourceFile($path);
            $template = $fpdi->importPage(1);
            $size = $fpdi->getTemplateSize($template);

            $width = 0.0;
            $height = 0.0;
            if (is_array($size)) {
                $width = isset($size['width']) ? (float) $size['width'] : (isset($size['w']) ? (float) $size['w'] : 0.0);
                $height = isset($size['height']) ? (float) $size['height'] : (isset($size['h']) ? (float) $size['h'] : 0.0);
            }

            return $width > $height ? 'horizontal' : 'vertical';
        } catch (\Throwable $exception) {
            return 'vertical';
        }
    }

    /**
     * Check whether the PDF merge library is available.
     */
    public function supports_pdf_merge()
    {
        return class_exists('\\Jurosh\\PDFMerge\\PDFMerger');
    }

    /**
     * Resolve the plugin slug used for the uploads subdirectory.
     */
    protected function get_storage_slug()
    {
        if (defined('Woo_Zo_Myeasy_Lite_SLUG')) {
            return Woo_Zo_Myeasy_Lite_SLUG;
        }

        return 'woo-zo-myeasy-lite';
    }

    /**
     * Return the absolute storage directory for generated PDFs.
     */
    public function get_storage_dir()
    {
        $upload_dir = wp_upload_dir();

        return trailingslashit($upload_dir['basedir']) . $this->get_storage_slug() . '/';
    }

    /**
     * Return the public storage URL for generated PDFs.
     */
    public function get_storage_url()
    {
        $upload_dir = wp_upload_dir();

        return trailingslashit($upload_dir['baseurl']) . $this->get_storage_slug() . '/';
    }

    /**
     * Ensure the storage directory exists and contains a safety index file.
     */
    public function ensure_storage()
    {
        $dir = $this->get_storage_dir();
        if (!wp_mkdir_p($dir)) {
            return false;
        }

        $index = $dir . 'index.php';
        if (!file_exists($index)) {
            file_put_contents($index, "<?php\n// Silence is golden.\n");
        }

        return is_writable($dir);
    }

    /**
     * Save a PDF binary to the uploads directory and return its path and URL.
     */
    public function save_pdf($filename, $binary)
    {
        if (!$this->ensure_storage()) {
            return false;
        }

        $path = $this->get_storage_dir() . sanitize_file_name($filename);
        if (false === file_put_contents($path, $binary)) {
            return false;
        }

        return array(
            'path' => $path,
            'url'  => $this->get_storage_url() . basename($path),
        );
    }

    /**
     * Return the public URL for a file path stored inside the plugin uploads directory.
     */
    public function get_file_url($path)
    {
        $path = (string) $path;
        if ('' === $path) {
            return '';
        }

        return $this->get_storage_url() . basename($path);
    }

    /**
     * Merge multiple stored PDF files into one final PDF when the merge library exists.
     */
    public function merge_pdfs(array $paths, $filename)
    {
        $paths = array_values(array_filter(array_map('strval', $paths)));
        if (empty($paths)) {
            return false;
        }

        if (1 === count($paths)) {
            return array(
                'path' => $paths[0],
                'url'  => $this->get_file_url($paths[0]),
            );
        }

        if (!$this->supports_pdf_merge() || !$this->ensure_storage()) {
            return false;
        }

        $target = $this->get_storage_dir() . sanitize_file_name($filename);
        $merger = new \Jurosh\PDFMerge\PDFMerger();

        foreach ($paths as $path) {
            if (!is_readable($path)) {
                continue;
            }

            $merger->addPDF($path, 'all', $this->get_pdf_orientation($path));
        }

        $merger->merge('file', $target);

        if (!file_exists($target)) {
            return false;
        }

        return array(
            'path' => $target,
            'url'  => $this->get_file_url($target),
        );
    }

    /**
     * Delete all stored PDF files and return the number of deleted files.
     */
    public function clear_all()
    {
        if (!$this->ensure_storage()) {
            return 0;
        }

        $deleted = 0;
        foreach (glob($this->get_storage_dir() . '*.pdf') as $file) {
            if (@unlink($file)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Count the generated PDF files currently stored by the plugin.
     */
    public function count_files()
    {
        if (!$this->ensure_storage()) {
            return 0;
        }

        return count(glob($this->get_storage_dir() . '*.pdf'));
    }

}
