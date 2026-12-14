<?php

namespace Jft;

require_once(__DIR__ . '/jDateTimePlus.php');

class Reading
{
    const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:105.0) Gecko/20100101 Firefox/105.0';
    const DEFAULT_CHAR_ENCODING = "UTF-8";
    const CSS_CLASS = 'jft-rendered-element';

    const DEFAULT_CONFIG = [
        'url' => 'https://jft.na.org/',
        'dom_element' => 'table',
        'footer' => '<div align="right" id="jft-subscribe" class="jft-rendered-element"><a href="https://www.jftna.org/jft-subscription.htm" target="_blank">Subscribe</a></div>',
        'language' => 'english'
    ];

    public function renderReading($atts = []): string
    {
        $args = shortcode_atts(['layout' => '', 'language' => '', 'timezone' => ''], $atts);
        // Allow a timezone override via URL query parameter (e.g. ?jft_timezone=Europe/Paris)
        // so a timezone switching button can link to the JFT for another timezone.
        if (!empty($_GET['jft_timezone']) && is_string($_GET['jft_timezone']) && preg_match('/^[A-Za-z_]+\/[A-Za-z_]+(\/[A-Za-z_]+)?$|^UTC$/', $_GET['jft_timezone'])) {
            $args['timezone'] = sanitize_text_field($_GET['jft_timezone']);
        }
        $layout = $this->sanitizeLayout($args);
        $language = $this->sanitizeLanguage($args);
        $timezone = $this->sanitizeTimezone($args);
        $languageConfig = $this->getLanguageConfig($language, $timezone);
        $response = $this->getJft($languageConfig);
        if ($layout == "block" && $language != "english") {
            return '<b>' . esc_html__('Fetch JFT Error', 'fetch-jft') . '</b> - ' . esc_html__('Block layout can only be used with English. Language set:', 'fetch-jft') . ' ' . esc_html($language);
        }
        return $this->getContent($layout, $response, $languageConfig);
    }

    protected function getLanguageConfig($language, $timezone = ''): array
    {
        $pdate = new \jDateTimePlus(true, true, 'Asia/Tehran');

        // Check for timezone setting for English
        $timezoneParam = '';
        if ($language === 'english') {
            // Prioritize shortcode timezone parameter over global setting
            $timezone_setting = !empty($timezone) ? $timezone : get_option('jft_timezone');
            if (!empty($timezone_setting)) {
                $timezoneParam = '?timeZone=' . urlencode($timezone_setting);
            }
        }

        $languageConfig = [
            'english' => [
                'url' => self::DEFAULT_CONFIG['url'] . $timezoneParam,
                'dom_element' => self::DEFAULT_CONFIG['dom_element'],
                'footer' => self::DEFAULT_CONFIG['footer'],
                'language' => self::DEFAULT_CONFIG['language']
            ],
            'spanish' => [
                'url' => 'https://fzla.org/wp-content/uploads/meditaciones/' . $this->getTimezoneDate('spanish', 'm/d') . ".html",
                'footer' => '',
                'dom_element' => '',
                'language' => 'spanish'
            ],
            'french' => [
                'url' => $this->getFrenchJftUrl($timezone),
                'footer' => '<br><p id="jft_copyright" class="jft-rendered-element"><a href="https://www.na.org/" target="_blank">Copyright (c) 2007-' . gmdate("Y") . ', NA World Services, Inc. All Rights Reserved</a></p>',
                'dom_element' => '*[@class=\'contenu-principal\']',
                'language' => 'french'
            ],
            'portuguese' => [
                'url' => 'https://na-pt.org/sph/',
                'footer' => '',
                'dom_element' => '*[@class=\'qx-rows\']',
                'exclude_dom_element' => 'div[@id="qx-row-731"]',
                'language' => 'portuguese'
            ],
            'german' => [
                'url' => 'https://narcotics-anonymous.de/artikel/nur-fuer-heute/',
                'footer' => '<div align="right" id="jft-subscribe" class="jft-rendered-element"><a href="https://narcotics-anonymous.de/artikel/nur-fuer-heute/" target="_blank">narcotics-anonymous.de</a></div>',
                'dom_element' => '',
                'language' => 'german'
            ],
            'italian' => [
                'url' => 'https://na-italia.org/get-jft',
                'footer' => '<div class=\'footer\'>Narcotici Anonimi Italia: <a href="https://na-italia.org/" target="_blank">https://na-italia.org</a></div>',
                'dom_element' => '*[@class=\'region region-content\']',
                'language' => 'italian'
            ],
            'russian' => [
                'url' => 'https://na-russia.org/meditation-today',
                'footer' => '',
                'dom_element' => '',
                'language' => 'russian'
            ],
            'japanese' => [
                'url' => 'http://najapan.org/just_for_today/',
                'footer' => '',
                'dom_element' => '*[@id=\'container\']',
                'language' => 'japanese'
            ],
            'swedish' => [
                'url' => 'https://www.nasverige.org/dagens-text/',
                'footer' => '',
                'dom_element' => 'div[contains(@class, "container py-5")]',
                'exclude_dom_element' => 'div[@class="row g-4 link-with-image undefined"]',
                'language' => 'swedish'
            ],
            'danish' => [
                'url' => 'https://www.nadanmark.dk/jft.json',
                'footer' => '',
                'dom_element' => '',
                'language' => 'danish'
            ],
            'farsi' => [
                'url' => 'https://nairan1.org/jft/page/' . $pdate->date("m-d", false, false) . '.html',
                'footer' => '<br><p id="jft_copyright" class="jft-rendered-element"><a href="http://nairan1.org/" target="_blank">انجمن معتادان گمنام ایران <br>شماره ثبت : 21065</a></p>',
                'dom_element' => '*[@id=\'table1\']',
                'language' => 'farsi'
            ]
        ];

        return $languageConfig[$language] ?? self::DEFAULT_CONFIG;
    }

    protected function sanitizeLayout(array $args): string
    {
        return !empty($args['layout']) ? sanitize_text_field(strtolower($args['layout'])) : sanitize_text_field(get_option('jft_layout'));
    }

    protected function sanitizeLanguage(array $args): string
    {
        return !empty($args['language']) ? sanitize_text_field(strtolower($args['language'])) : sanitize_text_field(get_option('jft_language'));
    }

    protected function sanitizeTimezone(array $args): string
    {
        return !empty($args['timezone']) ? sanitize_text_field($args['timezone']) : '';
    }

    protected function getJft(array $languageConfig): string
    {
        $charset = self::DEFAULT_CHAR_ENCODING;
        $get = wp_remote_get($languageConfig['url'], ['headers' => ['User-Agent' => self::USER_AGENT], 'timeout' => 60]);
        $contentTypeHeader = wp_remote_retrieve_header($get, 'content-type');
        if ($contentTypeHeader) {
            if (preg_match('/charset=([\w-]+)/i', $contentTypeHeader, $matches)) {
                $charset = $matches[1];
            }
        }
        $data = wp_remote_retrieve_body($get);
        // if content is not image, get html entities
        if ($contentTypeHeader && !strpos($contentTypeHeader, 'image')) {
            // Same result as the 'HTML-ENTITIES' target, which is deprecated as of PHP 8.2.
            $data = mb_encode_numericentity(mb_convert_encoding($data, 'UTF-8', $charset), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
        }
        return $data;
    }

    protected function getContent(string $layout, string $data, array $languageConfig): string
    {
        return $layout === 'block' ? $this->generateBlockContent($data, $languageConfig) : $this->generateContent($data, $languageConfig);
    }

    protected function generateBlockContent(string $data, array $languageConfig): string
    {
        $domDoc = $this->createDomDocument($data);
        $jft_ids = array('jft-date', 'jft-title', 'jft-page', 'jft-quote', 'jft-quote-source', 'jft-content', 'jft-thought', 'jft-copyright');
        $i = 0;
        $k = 1;
        $content = '<div id="jft-container" class="' . self::CSS_CLASS . '">';

        foreach ($domDoc->getElementsByTagName('tr') as $element) {
            if ($i != 5) {
                $formated_element = trim($element->nodeValue);
                $content .= '<div id="' . $jft_ids[$i] . '" class="' . self::CSS_CLASS . '">' . $formated_element . '</div>';
            } else {
                $values = [];
                $xpath = new \DOMXPath($domDoc);
                foreach ($xpath->query('//tr') as $row) {
                    $row_values = array();
                    foreach ($xpath->query('td', $row) as $cell) {
                        $innerHTML = '';
                        $children = $cell->childNodes;
                        foreach ($children as $child) {
                            $innerHTML .= $child->ownerDocument->saveXML($child);
                        }
                        $row_values[] = $innerHTML;
                    }
                    $values[] = $row_values;
                }
                $break_array = preg_split('/<br[^>]*>/i', (join('', $values[5])));
                $content .= '<div id="' . $jft_ids[$i] . '" class="' . self::CSS_CLASS . '">';
                foreach ($break_array as $p) {
                    if (!empty($p)) {
                        $formated_element = '<p id="' . $jft_ids[$i] . '-' . $k . '" class="' . self::CSS_CLASS . '">' . trim($p) . '</p>';
                        $content .= preg_replace("/<p[^>]*>([\s]|&nbsp;)*<\/p>/", '', $formated_element);
                        $k++;
                    }
                }
                $content .= '</div>';
            }
            $i++;
        }
        $content .= $languageConfig['footer'];
        $content .= '</div>';
        return $content;
    }

    protected function getTimezoneDate(string $language, $format = 'md'): string
    {
        $timezoneMap = [
            'swedish' => 'Europe/Stockholm',
            'danish' => 'Europe/Copenhagen',
            'italian' => 'Europe/Rome',
            'spanish' => 'America/Mexico_City',
        ];

        $timezone = array_key_exists($language, $timezoneMap) ? new \DateTimeZone($timezoneMap[$language]) : new \DateTimeZone('America/New_York');
        $date = new \DateTime('now', $timezone);
        return $date->format($format);
    }

    protected function getFrenchJftUrl(string $timezone = ''): string
    {
        // The French JFT source (jpa.narcotiquesanonymes.org) serves the Just For
        // Today entry for a given day through the `date` query parameter, so we can
        // request the entry matching the requested timezone instead of defaulting to
        // France time.
        return 'https://jpa.narcotiquesanonymes.org/?date=' . $this->getJftDate($timezone);
    }

    protected function getJftDate(string $timezone = ''): string
    {
        // Resolve the timezone to use for the JFT day: shortcode/URL parameter first,
        // then the plugin timezone setting, then Europe/Paris (source default).
        $timezone = !empty($timezone) ? sanitize_text_field($timezone) : get_option('jft_timezone');
        $timezone = !empty($timezone) ? $timezone : 'Europe/Paris';
        try {
            $date = new \DateTime('now', new \DateTimeZone($timezone));
            return $date->format('Y-m-d');
        } catch (\Exception $e) {
            return (new \DateTime('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d');
        }
    }

    protected function generateContent(string $data, array $languageConfig): string
    {
        $content = '<div id="jft-container" class="' . self::CSS_CLASS . '">';
        $language = $languageConfig['language'];
        $footer = $languageConfig['footer'];

        switch ($language) {
            case 'german':
                $content .= $this->generateGermanContent($data);
                break;
            case 'russian':
                $content .= $this->generateRussianContent($data);
                break;
            case 'danish':
                $content .= $this->generateDanishContent($data);
                break;
            case 'italian':
                $content .= $this->generateItalianContent($data);
                break;
            case 'spanish':
                $content .= $this->generateSpanishContent($data);
                break;
            default:
                $content .= $this->generateDefaultContent($data, $languageConfig);
                break;
        }

        $content .= $footer;
        $content .= '</div>';
        return $content;
    }

    /**
     * Render one reading as the same set of jft-* elements for every language
     * that is parsed field by field. Every value is plain text and is escaped here.
     */
    protected function renderEntry(array $entry): string
    {
        $content = '';
        foreach (['title' => 'jft-title', 'date' => 'jft-date', 'quote' => 'jft-quote', 'source' => 'jft-quote-source'] as $key => $id) {
            $content .= '<div id="' . $id . '" class="' . self::CSS_CLASS . '">' . esc_html($entry[$key] ?? '') . '</div>';
        }

        $content .= '<div id="jft-content" class="' . self::CSS_CLASS . '">';
        foreach ($entry['content'] ?? [] as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph !== '') {
                $content .= '<p class="' . self::CSS_CLASS . '">' . esc_html($paragraph) . '</p>';
            }
        }
        $content .= '</div>';

        $content .= '<div id="jft-thought" class="' . self::CSS_CLASS . '">' . esc_html($entry['thought'] ?? '') . '</div>';

        return $content;
    }

    /**
     * Collapse runs of whitespace (including no-break spaces and the hard line
     * breaks some sources wrap their text with) into single spaces.
     */
    protected function cleanText(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }

    /**
     * XPath test for one class name in an element's class list, in any order.
     */
    protected static function hasClass(string $class): string
    {
        return 'contains(concat(" ", normalize-space(@class), " "), " ' . $class . ' ")';
    }

    protected function generateGermanContent(string $data): string
    {
        $xpath = new \DOMXPath($this->createDomDocument($data));
        $container = $xpath->query('//div[@id="meditation-container"]')->item(0);
        if (!$container) {
            return '';
        }

        $field = function (string $id) use ($xpath, $container): string {
            $node = $xpath->query('./*[@id="' . $id . '"]', $container)->item(0);
            return $node ? $this->cleanText($node->textContent) : '';
        };

        $paragraphs = [];
        foreach ($xpath->query('./*[@id="meditation-content"]/p', $container) as $p) {
            $paragraphs[] = $this->cleanText($p->textContent);
        }

        return $this->renderEntry([
            'title' => $field('meditation-title'),
            'date' => $field('meditation-date'),
            'quote' => $field('meditation-quote'),
            'source' => $field('meditation-quote-source'),
            'content' => $paragraphs,
            'thought' => $field('meditation-thought'),
        ]);
    }

    protected function generateRussianContent(string $data): string
    {
        $dom = $this->createDomDocument($data);
        $xpath = new \DOMXPath($dom);
        $dateNode = $xpath->query('//*[@data-qa="meditation-date"]')->item(0);
        if (!$dateNode) {
            return '';
        }
        // Everything for today's reading sits in the column that holds the date.
        $container = $xpath->query('ancestor::div[' . self::hasClass('col-span-2') . '][1]', $dateNode)->item(0);
        if (!$container) {
            return '';
        }

        $first = function (string $query) use ($xpath, $container): string {
            $node = $xpath->query($query, $container)->item(0);
            return $node ? $this->cleanText($node->textContent) : '';
        };

        // The reading is one block: paragraphs split by <br>, ending with the "ТОЛЬКО СЕГОДНЯ:" thought.
        $paragraphs = [];
        $thought = '';
        $body = $xpath->query('.//div[' . self::hasClass('mt-8') . ']', $container)->item(0);
        if ($body) {
            foreach (preg_split('/<br\s*\/?>/i', $dom->saveHTML($body)) as $part) {
                $text = $this->cleanText(html_entity_decode(strip_tags($part), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($text === '') {
                    continue;
                }
                if (preg_match('/^ТОЛЬКО СЕГОДНЯ:/u', $text)) {
                    $thought = $text;
                } else {
                    $paragraphs[] = $text;
                }
            }
        }

        return $this->renderEntry([
            'title' => $first('.//div[' . self::hasClass('font-bold') . ']'),
            'date' => $this->cleanText($dateNode->textContent),
            'quote' => $first('.//div[' . self::hasClass('italic') . ']'),
            'source' => $first('.//div[' . self::hasClass('text-secondary-blue') . ' and not(@data-qa)]'),
            'content' => $paragraphs,
            'thought' => $thought,
        ]);
    }

    protected function generateDanishContent(string $data): string
    {
        $entries = json_decode($data, true);
        if (!is_array($entries)) {
            return '';
        }

        // The feed labels each entry with a Danish month name, so we map the current
        // month onto the same spelling to pick today's entry out of the full year.
        $months = [
            1 => 'januar', 2 => 'februar', 3 => 'marts', 4 => 'april',
            5 => 'maj', 6 => 'juni', 7 => 'juli', 8 => 'august',
            9 => 'september', 10 => 'oktober', 11 => 'november', 12 => 'december',
        ];

        $now = new \DateTime('now', new \DateTimeZone('Europe/Copenhagen'));
        $day = (int) $now->format('j');
        $month = $months[(int) $now->format('n')];

        $today = null;
        foreach ($entries as $entry) {
            if ((int) ($entry['day'] ?? 0) === $day && ($entry['month'] ?? '') === $month) {
                $today = $entry;
                break;
            }
        }
        if ($today === null) {
            return '';
        }

        return $this->renderEntry([
            'title' => $today['title'] ?? '',
            'date' => trim(($today['day'] ?? '') . '. ' . ($today['month'] ?? '')),
            'quote' => $today['quote'] ?? '',
            'source' => $today['source'] ?? '',
            'content' => preg_split('/\n/', trim($today['text'] ?? ''), -1, PREG_SPLIT_NO_EMPTY),
            'thought' => $today['jft'] ?? '',
        ]);
    }

    protected function generateItalianContent(string $data): string
    {
        $content = '';
        $italianJft = json_decode($data, true);
        foreach ($italianJft as $jftData) {
            $content .= $jftData['title'];
            $content .= $jftData['content'];
            $content .= $jftData['excerpt'];
        }
        return $content;
    }

    protected function generateSpanishContent(string $data): string
    {

        $domDoc = $this->createDomDocument($data);
        // Drop scripts the source page carries (e.g. a Cloudflare challenge snippet).
        foreach (iterator_to_array($domDoc->getElementsByTagName('script')) as $script) {
            $script->parentNode->removeChild($script);
        }
        $body = $domDoc->saveHTML($domDoc->getElementsByTagName('body')->item(0));
        $body .= <<<CON
    <style>
        @import url("https://forozonalatino.org/wp-content/uploads/meditaciones/css/sxh.css");
    </style>
CON;
        return str_replace(['<body>', '</body>'], '', $body);
    }

    protected function createDomDocument(string $data): \DOMDocument
    {
        $dom = new \DOMDocument();
        try {
            // Clear any previous XPath errors
            libxml_use_internal_errors(true);
            $dom->loadHTML($data);
            libxml_clear_errors();
        } catch (\Exception $e) {
            error_log('Error parsing HTML: ' . $e->getMessage());
        } finally {
            // Clear XPath errors
            libxml_use_internal_errors(false);
        }
        return $dom;
    }

    protected function excludeContent(\DOMDocument $dom, string $excludePath): void
    {
        // Clear any previous XPath errors
        libxml_use_internal_errors(true);
        $xpath = new \DOMXPath($dom);
        try {
            $divElements = $xpath->query('//' . $excludePath);
            // Check if any elements were found
            if ($divElements->length > 0) {
                // currently only extracting first matching div, can iterate if needed
                $targetDiv = $divElements->item(0);
                $targetDiv->parentNode->removeChild($targetDiv);
            }
        } catch (\Exception $e) {
            error_log('XPath query error: ' . $e->getMessage());
        } finally {
            // Clear XPath errors
            libxml_use_internal_errors(false);
        }
    }

    protected function generateDefaultContent(string $data, array $languageConfig): string
    {
        $domDoc = $this->createDomDocument($data);
        $xpath = new \DOMXpath($domDoc);
        $elements = $xpath->query("//" . $languageConfig['dom_element']);
        $reading = new \DOMDocument();
        foreach ($elements as $element) {
            $reading->appendChild($reading->importNode($element, true));
        }
        if (isset($languageConfig['exclude_dom_element']) && $languageConfig['exclude_dom_element'] != '') {
            $this->excludeContent($reading, $languageConfig['exclude_dom_element']);
        }
        return $reading->saveHTML();
    }
}
