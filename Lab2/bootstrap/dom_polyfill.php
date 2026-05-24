<?php

if (! class_exists('DOMNode')) {
    abstract class DOMNode
    {
        public string $nodeName = '';
        public ?string $nodeValue = null;
        public ?DOMNode $parentNode = null;
        /** @var array<int, DOMNode> */
        public array $childNodes = [];
        public ?DOMNode $previousSibling = null;
        public ?DOMNode $nextSibling = null;
        public ?DOMDocument $ownerDocument = null;
    }

    class DOMText extends DOMNode
    {
        public function __construct(string $value = '')
        {
            $this->nodeName = '#text';
            $this->nodeValue = $value;
        }
    }

    class DOMComment extends DOMNode
    {
        public function __construct(string $value = '')
        {
            $this->nodeName = '#comment';
            $this->nodeValue = $value;
        }
    }

    class DOMElement extends DOMNode
    {
        /** @var array<string, string> */
        private array $attributes = [];

        public function __construct(string $name = 'div', array $attributes = [])
        {
            $this->nodeName = $name;
            $this->attributes = $attributes;
        }

        public function getAttribute(string $name): string
        {
            return $this->attributes[$name] ?? '';
        }

        public function setAttribute(string $name, string $value): void
        {
            $this->attributes[$name] = $value;
        }
    }

    class DOMDocument
    {
        private DOMElement $body;

        public function __construct()
        {
            $this->body = new DOMElement('body');
            $this->body->ownerDocument = $this;
        }

        public function loadHTML(string $html, int $options = 0): bool
        {
            $html = preg_replace('/^<\?xml[^>]*>\s*/', '', $html) ?? $html;
            $this->body = new DOMElement('body');
            $this->body->ownerDocument = $this;
            $stack = [$this->body];

            $tokens = preg_split('/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

            foreach ($tokens as $token) {
                if ($token === '') {
                    continue;
                }

                if ($token[0] !== '<') {
                    $text = new DOMText(html_entity_decode($token));
                    $this->appendNode(end($stack), $text);
                    continue;
                }

                if (preg_match('/^<!--(.*?)-->$/s', $token, $matches)) {
                    $this->appendNode(end($stack), new DOMComment($matches[1]));
                    continue;
                }

                if (preg_match('/^<\s*\/\s*([a-zA-Z0-9:-]+)\s*>$/', $token, $matches)) {
                    $closing = strtolower($matches[1]);
                    while (count($stack) > 1) {
                        $node = array_pop($stack);
                        if ($node instanceof DOMElement && $node->nodeName === $closing) {
                            break;
                        }
                    }
                    continue;
                }

                if (preg_match('/^<\s*([a-zA-Z0-9:-]+)([^>]*)>$/', $token, $matches)) {
                    $name = strtolower($matches[1]);
                    $attrs = $this->parseAttributes($matches[2] ?? '');
                    $node = new DOMElement($name, $attrs);
                    $this->appendNode(end($stack), $node);

                    if (! preg_match('/\/\s*>$/', $token) && ! in_array($name, ['br', 'hr', 'img', 'meta', 'input', 'link'], true)) {
                        $stack[] = $node;
                    }
                }
            }

            return true;
        }

        public function getElementsByTagName(string $name): DOMNodeList
        {
            return new DOMNodeList($name === 'body' ? [$this->body] : []);
        }

        public function saveXML(DOMNode $node): string
        {
            if ($node instanceof DOMText) {
                return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }

            if ($node instanceof DOMComment) {
                return '<!--'.($node->nodeValue ?? '').'-->';
            }

            if ($node instanceof DOMElement) {
                $attrs = '';
                if (method_exists($node, 'getAttribute')) {
                    foreach (['class', 'href'] as $attr) {
                        $value = $node->getAttribute($attr);
                        if ($value !== '') {
                            $attrs .= ' '.$attr.'="'.htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'"';
                        }
                    }
                }

                $html = '<'.$node->nodeName.$attrs.'>';
                foreach ($node->childNodes as $child) {
                    $html .= $this->saveXML($child);
                }
                $html .= '</'.$node->nodeName.'>';

                return $html;
            }

            return '';
        }

        private function appendNode(DOMNode $parent, DOMNode $child): void
        {
            $child->ownerDocument = $this;
            $child->parentNode = $parent;
            $siblings = $parent->childNodes;
            $last = $siblings ? $siblings[array_key_last($siblings)] : null;
            if ($last instanceof DOMNode) {
                $last->nextSibling = $child;
                $child->previousSibling = $last;
            }
            $parent->childNodes[] = $child;
        }

        /**
         * @return array<string, string>
         */
        private function parseAttributes(string $attrString): array
        {
            $attributes = [];
            if (preg_match_all('/([a-zA-Z0-9:-]+)\s*=\s*"([^"]*)"/', $attrString, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $attributes[strtolower($match[1])] = html_entity_decode($match[2]);
                }
            }

            return $attributes;
        }
    }

    class DOMNodeList
    {
        /** @param array<int, DOMNode> $nodes */
        public function __construct(private array $nodes) {}

        public function item(int $index): ?DOMNode
        {
            return $this->nodes[$index] ?? null;
        }
    }
}
