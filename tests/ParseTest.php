<?php

namespace Pop\Dom\Test;

use Pop\Dom\Document;
use Pop\Dom\Child;
use PHPUnit\Framework\TestCase;

class ParseTest extends TestCase
{

    public function testParseString()
    {
        $html = <<<HTML
<html>
    <head>
        <title>Hello World Title</title>
    </head>
    <body>
        <h1 class="top-header" id="header">Hello World Header</h1>
        <p>How are <em>YOU</em> doing <strong><em>today</em></strong>???</p>
        <p class="special-p">Some <strong class="bold">more</strong> text.</p>
    </body>
</html>
HTML;
        $doc = new Document(Document::HTML);
        $doc->addChild(Child::parseString($html));
        $render = (string)$doc;
        $this->assertStringContainsString('<title>Hello World Title</title>', $render);
        $this->assertStringContainsString('class="top-header"', $render);
        $this->assertStringContainsString('<p class="special-p">', $render);
    }

    public function testParseStringReattachesInterleavedSiblingText()
    {
        $html = <<<HTML
<html>
    <body>
        <p>How are <em>YOU</em> doing <strong><em>today</em></strong>???</p>
        <p class="special-p">Some <strong class="bold">more</strong> text.</p>
    </body>
</html>
HTML;
        $body = Child::parseString($html)->getChild(1);

        $this->assertEquals('How are YOU doing today? ? ? ', $body->getChild(0)->getTextContent(true));
        $this->assertEquals('Some more text. ', $body->getChild(1)->getTextContent(true));
    }

    public function testParseFile()
    {
        $doc = new Document(Document::HTML);
        $doc->addChild(Child::parseFile(__DIR__ . '/tmp/test.html'));
        $render = (string)$doc;
        $this->assertStringContainsString('<title>Hello World Title</title>', $render);
        $this->assertStringContainsString('class="top-header"', $render);
        $this->assertStringContainsString('<p class="special-p">', $render);
    }

    public function testParseFileException()
    {
        $this->expectException('Pop\Dom\Exception');
        $doc = new Document(Document::HTML);
        $doc->addChild(Child::parseFile(__DIR__ . '/tmp/bad.html'));
    }

    public function testParseFileWithMultipleTopLevelNodesReturnsArray()
    {
        $children = Child::parseFile(__DIR__ . '/tmp/fragment.html');
        $this->assertIsArray($children);
        $this->assertEquals('one', $children[0]->getNodeValue());
        $this->assertEquals('two', $children[1]->getNodeValue());
    }

    public function testParseStringNestedSameNameList()
    {
        $ul = Child::parseString('<ul><li>One<ul><li>Two</li></ul></li><li>Three</li></ul>')[0];
        $this->assertEquals('ul', $ul->getNodeName());
        $this->assertCount(2, $ul->getChildNodes());
        $this->assertEquals('One', $ul->getChild(0)->getNodeValue());
        $this->assertEquals('Three', $ul->getChild(1)->getNodeValue());
        $inner = $ul->getChild(0)->getChild(0);
        $this->assertEquals('ul', $inner->getNodeName());
        $this->assertCount(1, $inner->getChildNodes());
        $this->assertEquals('Two', $inner->getChild(0)->getNodeValue());
    }

    public function testParseStringNestedSameNameDivs()
    {
        $div = Child::parseString('<div><div><div><p>A</p></div><p>B</p></div><p>C</p></div>')[0];
        $this->assertCount(2, $div->getChildNodes());
        $this->assertEquals('C', $div->getChild(1)->getNodeValue());
        $middle = $div->getChild(0);
        $this->assertCount(2, $middle->getChildNodes());
        $this->assertEquals('B', $middle->getChild(1)->getNodeValue());
        $inner = $middle->getChild(0);
        $this->assertCount(1, $inner->getChildNodes());
        $this->assertEquals('A', $inner->getChild(0)->getNodeValue());
    }

    public function testParseStringNestedSameNameTrailingText()
    {
        $div = Child::parseString('<div><div><div><span>a</span> t1</div> t2</div> t3</div>')[0];
        $this->assertCount(2, $div->getChildNodes());
        $this->assertEquals('#text', $div->getChild(1)->getNodeName());
        $this->assertEquals('t3', $div->getChild(1)->getNodeValue());
        $middle = $div->getChild(0);
        $this->assertCount(2, $middle->getChildNodes());
        $this->assertEquals('t2', $middle->getChild(1)->getNodeValue());
        $inner = $middle->getChild(0);
        $this->assertCount(2, $inner->getChildNodes());
        $this->assertEquals('a', $inner->getChild(0)->getNodeValue());
        $this->assertEquals('t1', $inner->getChild(1)->getNodeValue());
    }

    public function testParseStringTextAfterVoidElement()
    {
        foreach (['<p>Text <img src="a.png"> after</p>', '<p>Text <input type="text"> after</p>'] as $html) {
            $p = Child::parseString($html)[0];
            $this->assertEquals('Text', $p->getNodeValue());
            $this->assertCount(2, $p->getChildNodes());
            $this->assertNull($p->getChild(0)->getNodeValue());
            $this->assertEquals('#text', $p->getChild(1)->getNodeName());
            $this->assertEquals('after', $p->getChild(1)->getNodeValue());
        }
    }

    public function testParseStringPreKeepsWhiteSpaceAroundInlineTags()
    {
        $pre = Child::parseString("<pre>x\n<b>bold</b>\ny</pre>")[0];
        $this->assertEquals("x\n", $pre->getNodeValue());
        $this->assertEquals('bold', $pre->getChild(0)->getNodeValue());
        $this->assertEquals("\ny", $pre->getChild(1)->getNodeValue());
        $this->assertEquals("<pre>x\n<b>bold</b>\ny</pre>\n", $pre->render());
    }

    public function testParseStringPreKeepsWhiteSpaceInHighlightedCode()
    {
        $html = "<pre><code><span>a</span> = 1;\n<span>b</span> = 2;\n</code></pre>";
        $pre  = Child::parseString($html)[0];
        $code = $pre->getChild(0);
        $this->assertCount(4, $code->getChildNodes());
        $this->assertEquals(" = 1;\n", $code->getChild(1)->getNodeValue());
        $this->assertEquals(" = 2;\n", $code->getChild(3)->getNodeValue());
        $this->assertEquals($html . "\n", $pre->render());
    }

    public function testParseStringPreKeepsLeadingWhiteSpace()
    {
        $pre = Child::parseString("<pre>  indented\n    more</pre>")[0];
        $this->assertEquals("  indented\n    more", $pre->getNodeValue());
    }

    public function testParseStringPreDropsSingleNewlineAfterOpeningTag()
    {
        $pre = Child::parseString("<pre>\n    indented first line\nsecond</pre>")[0];
        $this->assertEquals("    indented first line\nsecond", $pre->getNodeValue());

        $textarea = Child::parseString("<textarea>\nx</textarea>")[0];
        $this->assertEquals('x', $textarea->getNodeValue());

        $pre = Child::parseString("<pre>\n<b>b</b>\ny</pre>")[0];
        $this->assertNull($pre->getNodeValue());
        $this->assertEquals('b', $pre->getChild(0)->getNodeName());
    }

    public function testParseStringPreDropsOnlyOneNewlineAndOnlyDirectlyAfterTag()
    {
        $pre = Child::parseString("<pre>\n\nblank first</pre>")[0];
        $this->assertEquals("\nblank first", $pre->getNodeValue());

        $pre = Child::parseString("<pre><code>\nx</code></pre>")[0];
        $this->assertEquals("\nx", $pre->getChild(0)->getNodeValue());
    }

    public function testParseStringPreLeadingNewlineRoundTrips()
    {
        $html = "<pre>\n\nblank first</pre>";
        $pre  = Child::parseString($html)[0];
        $this->assertEquals("<pre>\n\nblank first</pre>\n", $pre->render());
        $this->assertEquals("\nblank first", Child::parseString($pre->render())[0]->getNodeValue());
    }

    public function testParseStringOutsidePreStillTrimsText()
    {
        $p = Child::parseString("<p>  Text\n<b>bold</b>\n after  </p>")[0];
        $this->assertEquals('Text', $p->getNodeValue());
        $this->assertEquals('after', $p->getChild(1)->getNodeValue());
    }

    public function testParseStringWithNoElementsReturnsNull()
    {
        $this->assertNull(Child::parseString('   '));
    }


    public function testParsePartial()
    {
        $html = <<<HTML
        <h1 class="top-header" id="header">Hello World Header</h1>
        <p>How are <em>YOU</em> doing <strong><em>today</em></strong>???</p>
        <p class="special-p">Some <strong class="bold">more</strong> text.</p>
HTML;
        $doc = new Document(Document::HTML);
        $doc->addChildren(Child::parseString($html));
        $render = (string)$doc;
        $this->assertStringContainsString('class="top-header"', $render);
        $this->assertStringContainsString('<p class="special-p">', $render);
    }

    public function testParseStringKeepSpacesKeepsEdgeSpaces()
    {
        $p = Child::parseString('<p>X <strong>B</strong> (z</p>', true)[0];
        $this->assertSame('X ', $p->getNodeValue());
        $this->assertSame('strong', $p->getChild(0)->getNodeName());
        $this->assertSame('B', $p->getChild(0)->getNodeValue());
        $this->assertSame('#text', $p->getChild(1)->getNodeName());
        $this->assertSame(' (z', $p->getChild(1)->getNodeValue());
    }

    public function testParseStringKeepSpacesCollapsesEdgeWhitespace()
    {
        $p = Child::parseString("<p>\n   Hello\n  <b>B</b>\n\n</p>", true)[0];
        $this->assertSame(' Hello ', $p->getNodeValue());
        $this->assertSame('B', $p->getChild(0)->getNodeValue());
        $this->assertSame('#text', $p->getChild(1)->getNodeName());
        $this->assertSame(' ', $p->getChild(1)->getNodeValue());
    }

    public function testParseStringKeepSpacesKeepsWhitespaceOnlyText()
    {
        $p = Child::parseString('<p><b>A</b> <b>B</b></p>', true)[0];
        $this->assertSame(['b', '#text', 'b'], array_map(fn($c) => $c->getNodeName(), $p->getChildNodes()));
        $this->assertSame(' ', $p->getChild(1)->getNodeValue());
    }

    public function testParseStringTrimsByDefault()
    {
        $p = Child::parseString('<p>X <strong>B</strong> (z</p>')[0];
        $this->assertSame('X', $p->getNodeValue());
        $this->assertSame('(z', $p->getChild(1)->getNodeValue());

        $p = Child::parseString('<p><b>A</b> <b>B</b></p>')[0];
        $this->assertSame(['b', 'b'], array_map(fn($c) => $c->getNodeName(), $p->getChildNodes()));
    }

    public function testParseStringKeepSpacesLeavesPreAlone()
    {
        $this->assertSame(
            Child::parseString("<pre>  x\n</pre>")[0]->getNodeValue(),
            Child::parseString("<pre>  x\n</pre>", true)[0]->getNodeValue()
        );
    }

}
