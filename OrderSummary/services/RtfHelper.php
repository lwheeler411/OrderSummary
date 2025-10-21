<?php
// /services/RtfHelper.php
// Helper class for RTF to HTML conversion

class RtfHelper {
    /**
     * Convert RTF content to HTML
     * This is a simplified converter that handles basic RTF formatting
     */
    public static function rtfToHtml($rtf) {
        if (empty($rtf)) {
            return '';
        }
        
        // Remove RTF header and control words
        $text = preg_replace('/\{\\\\rtf1[^}]*\}/i', '', $rtf);
        
        // Remove font table
        $text = preg_replace('/\{\\\\fonttbl[^}]*\}/i', '', $text);
        
        // Remove color table
        $text = preg_replace('/\{\\\\colortbl[^}]*\}/i', '', $text);
        
        // Remove other RTF control groups
        $text = preg_replace('/\{\\\\[^}]*\}/i', '', $text);
        
        // Handle bold text: \b text \b0
        $text = preg_replace('/\\\\b\s+([^\\\\]+?)\\\\b0/i', '<strong>$1</strong>', $text);
        $text = preg_replace('/\\\\b\s+/i', '<strong>', $text);
        $text = preg_replace('/\\\\b0\s*/i', '</strong>', $text);
        
        // Handle italic text: \i text \i0
        $text = preg_replace('/\\\\i\s+([^\\\\]+?)\\\\i0/i', '<em>$1</em>', $text);
        $text = preg_replace('/\\\\i\s+/i', '<em>', $text);
        $text = preg_replace('/\\\\i0\s*/i', '</em>', $text);
        
        // Handle underline text: \ul text \ulnone
        $text = preg_replace('/\\\\ul\s+([^\\\\]+?)\\\\ulnone/i', '<u>$1</u>', $text);
        $text = preg_replace('/\\\\ul\s+/i', '<u>', $text);
        $text = preg_replace('/\\\\ulnone\s*/i', '</u>', $text);
        
        // Handle paragraph breaks: \par
        $text = preg_replace('/\\\\par\s*/i', '<br>', $text);
        
        // Handle line breaks: \line
        $text = preg_replace('/\\\\line\s*/i', '<br>', $text);
        
        // Remove remaining backslash commands (e.g., \fs20, \f0, etc.)
        $text = preg_replace('/\\\\[a-z]+\-?[0-9]*/i', '', $text);
        
        // Remove curly braces
        $text = str_replace(['{', '}'], '', $text);
        
        // Clean up extra whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        // Convert to HTML entities for safety
        $text = htmlspecialchars_decode($text);
        
        return $text;
    }
    
    /**
     * Strip RTF formatting completely and return plain text
     */
    public static function rtfToPlainText($rtf) {
        $html = self::rtfToHtml($rtf);
        return strip_tags($html);
    }
}
