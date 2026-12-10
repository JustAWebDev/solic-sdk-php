<?php

namespace Solic\Tests;

use DOMDocument;
use DOMXPath;
use PHPUnit\Framework\TestCase;
use Solic\View;

final class ViewTest extends TestCase
{
    public function testRendersAJsonApiResponse(): void
    {
        $html = (new View())->render(json_encode($this->response(), JSON_THROW_ON_ERROR), '/submit');

        self::assertSame('contact-form', $this->xpath($html)->evaluate('string(//form/@id)'));
        self::assertSame('/submit', $this->xpath($html)->evaluate('string(//form/@action)'));
    }

    public function testJsonAndObjectInputsRenderIdentically(): void
    {
        $data = $this->response();
        $view = new View();

        self::assertSame(
            $view->render($data, '/submit'),
            $view->render(json_encode($data, JSON_THROW_ON_ERROR), '/submit')
        );
    }

    public function testRendersFormMethodCsrfTokenFieldsAndSubmitButton(): void
    {
        $xpath = $this->xpath((new View())->render($this->response(), '/submit'));

        self::assertSame('post', $xpath->evaluate('string(//form/@method)'));
        self::assertSame('fixture-csrf', $xpath->evaluate('string(//input[@name="csrf_token"]/@value)'));
        self::assertSame('hidden', $xpath->evaluate('string(//input[@name="csrf_token"]/@type)'));
        self::assertSame('text', $xpath->evaluate('string(//input[@name="field_name"]/@type)'));
        self::assertSame('email', $xpath->evaluate('string(//input[@name="field_email"]/@type)'));
        self::assertSame('field_name', $xpath->evaluate('string(//label[text()="Your name"]/@for)'));
        self::assertSame('field_name', $xpath->evaluate('string(//input[@name="field_name"]/@id)'));
        self::assertSame(1, $xpath->query('//textarea[@name="field_message" and @id="field_message"]')->length);
        self::assertSame('Send', $xpath->evaluate('string(//input[@type="submit"]/@value)'));
    }

    public function testHoneypotRendersAsATextFieldWithHiddenWrapperCss(): void
    {
        $html = (new View())->render($this->response(), '/submit');
        $xpath = $this->xpath($html);

        self::assertSame('text', $xpath->evaluate('string(//input[@name="field_trap"]/@type)'));
        self::assertSame(1, $xpath->query('//div[@class="form-group field_trap"]/input[@name="field_trap"]')->length);
        self::assertMatchesRegularExpression('/\.form-group\.field_trap\s*\{\s*display:\s*none;\s*\}/', $html);
    }

    public function testEscapesFormAttributesAndFieldLabels(): void
    {
        $data = $this->response();
        $payload = '\"><script>alert("fixture")</script>&';
        $data->data[0]->name = $payload;
        $data->data[0]->csrf_token = $payload;
        $data->data[0]->fields[0]->name = $payload;

        $html = (new View())->render($data, $payload);
        $xpath = $this->xpath($html);

        self::assertSame(0, $xpath->query('//script')->length);
        self::assertStringNotContainsString('<script>', $html);
        self::assertSame($payload, $xpath->evaluate('string(//form/@id)'));
        self::assertSame($payload, $xpath->evaluate('string(//form/@action)'));
        self::assertSame($payload, $xpath->evaluate('string(//input[@name="csrf_token"]/@value)'));
        self::assertSame($payload, $xpath->evaluate('string(//label[@for="field_name"])'));
    }

    public function testAdditionalContentIsEscapedByDefault(): void
    {
        $content = '<strong>Example & "quoted"</strong>';

        $html = (new View())->render($this->response(), '/submit', $content);

        self::assertStringContainsString(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'), $html);
        self::assertSame(0, $this->xpath($html)->query('//strong')->length);
    }

    public function testExplicitEscapeFlagEscapesAdditionalContent(): void
    {
        $content = '<script>alert("fixture")</script>';

        $html = (new View())->render($this->response(), '/submit', $content, true);

        self::assertStringContainsString(htmlspecialchars($content, ENT_QUOTES, 'UTF-8'), $html);
        self::assertSame(0, $this->xpath($html)->query('//script')->length);
    }

    public function testTrustedContentCanBeRenderedRawByExplicitOptIn(): void
    {
        $content = '<strong data-fixture="trusted">Trusted content</strong>';

        $html = (new View())->render($this->response(), '/submit', $content, false);

        self::assertStringContainsString($content, $html);
        self::assertSame('Trusted content', $this->xpath($html)->evaluate('string(//strong[@data-fixture="trusted"])'));
    }

    public function testOmittedAdditionalContentIsTheSameAsAnEmptyString(): void
    {
        $view = new View();
        $data = $this->response();

        self::assertSame($view->render($data, '/submit'), $view->render($data, '/submit', ''));
    }

    public function testRendersTheFirstFormFromTheApiResponse(): void
    {
        $data = $this->response();
        $second = clone $data->data[0];
        $second->name = 'second-form';
        $data->data[] = $second;

        $xpath = $this->xpath((new View())->render($data, '/submit'));

        self::assertSame(1, $xpath->query('//form')->length);
        self::assertSame('contact-form', $xpath->evaluate('string(//form/@id)'));
    }

    public function testFormWithNoFieldsStillIncludesCsrfAndSubmitInputs(): void
    {
        $data = $this->response();
        $data->data[0]->fields = [];

        $xpath = $this->xpath((new View())->render($data, '/submit'));

        self::assertSame(1, $xpath->query('//form')->length);
        self::assertSame(2, $xpath->query('//input')->length);
        self::assertSame(0, $xpath->query('//textarea | //label')->length);
    }

    public function testRenderingDoesNotMutateTheSuppliedObject(): void
    {
        $data = $this->response();
        $before = json_encode($data, JSON_THROW_ON_ERROR);

        (new View())->render($data, '/submit');

        self::assertSame($before, json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function testFieldsAndHoneypotCssRenderInResponseOrder(): void
    {
        $data = $this->response();
        $data->data[0]->fields = array_merge(
            [(object) ['name' => 'First trap', 'field_token' => 'trap_a', 'type' => 'honeypot']],
            $data->data[0]->fields
        );

        $html = (new View())->render($data, '/submit');
        $xpath = $this->xpath($html);
        $tokens = [];
        foreach ($xpath->query('//form//div[contains(@class,"form-group")]') as $div) {
            $tokens[] = $div->getElementsByTagName('label')->item(0)->getAttribute('for');
        }

        self::assertSame(['trap_a', 'field_name', 'field_email', 'field_message', 'field_trap'], $tokens);
        self::assertLessThan(
            strpos($html, '.form-group.field_trap'),
            strpos($html, '.form-group.trap_a')
        );
        // csrf field precedes fields; submit follows them.
        $names = [];
        foreach ($xpath->query('//form//input|//form//textarea') as $node) {
            $names[] = $node->getAttribute('name');
        }
        self::assertSame(
            ['csrf_token', 'trap_a', 'field_name', 'field_email', 'field_message', 'field_trap', 'submit_button'],
            $names
        );
    }

    public function testHoneypotCssIsOnlyEmittedForHoneypotFields(): void
    {
        $data = $this->response();
        $data->data[0]->fields = array_slice($data->data[0]->fields, 0, 3);

        self::assertStringNotContainsString('display: none', (new View())->render($data, '/submit'));
    }

    public function testEscapingMatchesBladeEchoSemantics(): void
    {
        $data = $this->response();
        $data->data[0]->fields[0]->name = 'A <b> & &amp; "q" \'s';

        $html = (new View())->render($data, '/submit', '&amp; <i>');

        self::assertStringContainsString('A &lt;b&gt; &amp; &amp;amp; &quot;q&quot; &#039;s', $html);
        self::assertStringContainsString('&amp;amp; &lt;i&gt;', $html);
    }

    public function testMalformedUtf8IsReplacedRatherThanDropped(): void
    {
        $data = $this->response();
        $data->data[0]->fields[0]->name = "abc\xB1def <b>\"'";

        $html = (new View())->render($data, '/submit', "x\xB1y <i>");

        self::assertStringContainsString("abc\u{FFFD}def &lt;b&gt;&quot;&#039;", $html);
        self::assertStringContainsString("x\u{FFFD}y &lt;i&gt;", $html);
        self::assertStringNotContainsString("\xB1", $html);
    }

    public function testRenderingDoesNotLeakOutputBuffersWhenTheTemplateFails(): void
    {
        $dir = sys_get_temp_dir() . '/solic-view-' . bin2hex(random_bytes(6));
        mkdir($dir);
        file_put_contents(
            $dir . '/form.php',
            "<?php echo 'partial output'; ob_start(); echo 'nested'; throw new \\LogicException('template failure');"
        );

        $view = new class($dir) extends View {
            public function __construct(string $path)
            {
                parent::__construct();
                $this->viewPath = $path;
            }
        };

        $level = ob_get_level();
        $caught = null;

        try {
            $view->render($this->response(), '/submit');
        } catch (\LogicException $e) {
            $caught = $e;
        } finally {
            unlink($dir . '/form.php');
            rmdir($dir);
        }

        self::assertNotNull($caught, 'The failing template must propagate its exception.');
        self::assertSame('template failure', $caught->getMessage());
        self::assertSame($level, ob_get_level());
    }

    public function testComposerManifestDoesNotRequireObsoleteBladeStack(): void
    {
        $composer = json_decode(file_get_contents(__DIR__ . '/../composer.json'), true, 512, JSON_THROW_ON_ERROR);
        $constraints = array_merge($composer['require'], $composer['conflict'] ?? []);

        self::assertArrayNotHasKey('jenssegers/blade', $constraints);
        self::assertArrayNotHasKey('illuminate/view', $constraints);
        self::assertSame('>=8.1', $composer['require']['php']);
    }

    private function response(): object
    {
        // Representative data shape used by View, not a live Solic response.
        return (object) ['data' => [(object) [
            'name' => 'contact-form',
            'csrf_token' => 'fixture-csrf',
            'fields' => [
                (object) ['name' => 'Your name', 'field_token' => 'field_name', 'type' => 'text'],
                (object) ['name' => 'Email address', 'field_token' => 'field_email', 'type' => 'email'],
                (object) ['name' => 'Message', 'field_token' => 'field_message', 'type' => 'textarea'],
                (object) ['name' => 'Leave blank', 'field_token' => 'field_trap', 'type' => 'honeypot'],
            ],
        ]]];
    }

    private function xpath(string $html): DOMXPath
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument();
            $document->loadHTML('<?xml encoding="UTF-8">' . $html);

            return new DOMXPath($document);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
