<?php
// /helpers/RtfHelper.php
// Helper class for converting RTF to HTML

class RtfHelper {
    /**
     * Convert RTF text to HTML for web display
     * This is a basic RTF to HTML converter focusing on common formatting
     * 
     * @param string $rtf The RTF content
     * @return string HTML formatted text
     */
    public static function rtfToHtml($rtf) {
        if (empty($rtf)) {
            return '';
        }
        
        // Remove RTF header and control words
        $text = $rtf;
        
        // Remove RTF header block {...}
        $text = preg_replace('/\{\\\\rtf[^}]*\}/', '', $text);
        
        // Extract plain text from RTF, removing control words
        // Remove control words like \par, \b, \i, etc.
        $text = preg_replace('/\\\\[a-z]+(-?\d+)?[ ]?/', '', $text);
        
        // Remove braces
        $text = str_replace(['{', '}'], '', $text);
        
        // Convert line breaks
        $text = str_replace(['\\line', '\\par'], '<br>', $text);
        
        // Decode special characters
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        
        // Trim whitespace
        $text = trim($text);
        
        return $text;
    }
    
    /**
     * Strip all RTF formatting and return plain text
     * 
     * @param string $rtf The RTF content
     * @return string Plain text
     */
    public static function rtfToPlainText($rtf) {
        if (empty($rtf)) {
            return '';
        }
        
        $text = self::rtfToHtml($rtf);
        
        // Remove any remaining HTML tags
        $text = strip_tags($text);
        
        return $text;
    }
}
