<?php

namespace Pop\Dom\Test;

use Pop\Dom\Child;
use PHPUnit\Framework\TestCase;

class ChildTest extends TestCase
{

    public function testConstructor()
    {
        $child = new Child('h1', 'Hello World', [
            'indent'        => '    ',
            'attributes'    => ['style' => 'width: 100px;'],
            'childrenFirst' => true,
            'whitespace'    => true,
            'cData'         => false
        ]);
        $this->assertInstanceOf('Pop\Dom\Child', $child);
        $child->setNodeName('title');
        $child->setNodeValue('Hello World!');
        $this->assertEquals('title', $child->getNodeName());
        $this->assertEquals('Hello World!', $child->getNodeValue());
    }

    public function testChildrenFirst()
    {
        $child = new Child('h1', 'Hello World', [
            'indent'        => '    ',
            'attributes'    => ['style' => 'width: 100px;'],
            'childrenFirst' => true
        ]);
        $this->assertTrue($child->isChildrenFirst());
        $child->setChildrenFirst(false);
        $this->assertFalse($child->isChildrenFirst());
    }

    public function testCreate()
    {
        $child = Child::create('h1', 'Hello World', [
            'attributes' => [
                'style' => 'color: #f00;'
            ]
        ]);
        $this->assertInstanceOf('Pop\Dom\Child', $child);
    }

    public function testHasChildNodes()
    {
        $child = new Child('h1', 'Hello World');
        $child->addChild(new Child('p', 'Paragraph'));
        $child->addChildren([new Child('h1', 'Hello World'), new Child('h3', 'Hey!')]);
        $this->assertTrue($child->hasChildNodes());
    }

    public function testGetChildNodes()
    {
        $child = new Child('h1', 'Hello World');
        $child->addChild(new Child('p', 'Paragraph'));
        $child->addChildren([new Child('h1', 'Hello World'), new Child('h3', 'Hey!')]);
        $this->assertEquals(3, count($child->getChildNodes()));
    }

    public function testAddChildrenException()
    {
        $this->expectException('Pop\Dom\Exception');
        $child = new Child('h1', 'Hello');
        $child->addChildren('h4');
    }

    public function testRemove()
    {
        $child = new Child('h1', 'Hello World');
        $child->addChild(new Child('p', 'Paragraph'));
        $child->addChildren([new Child('h1', 'Hello World'), new Child('h3', 'Hey!')]);
        $child->addChildren(new Child('h4', 'Bye!'));
        $this->assertEquals(4, count($child->getChildren()));
        $child->removeChildren();
        $this->assertEquals(0, count($child->getChildren()));
    }

    public function testRemoveChildReindexesRemainingChildren()
    {
        $child = new Child('h1', 'Hello World');
        $child->addChild(new Child('a'));
        $child->addChild(new Child('b'));
        $child->addChild(new Child('c'));
        $child->removeChild(0);
        $this->assertEquals('b', $child->getChild(0)->getNodeName());
        $this->assertEquals('c', $child->getChild(1)->getNodeName());
    }

    public function testAttributes()
    {
        $child = new Child('h1', 'Hello World');
        $child->setAttribute('class', 'header');
        $child->setAttributes([
            'id'    => 'header',
            'style' => 'display: block;'
        ]);
        $this->assertTrue($child->hasAttribute('id'));
        $this->assertEquals('header', $child->getAttribute('id'));
        $this->assertEquals(3, count($child->getAttributes()));
        $child->removeAttribute('id');
        $this->assertNull($child->getAttribute('id'));
    }

    public function testRender()
    {
        $child = new Child('h1', 'Header');
        $child->setIndent('    ');
        $child->setAttributes([
            'id'    => 'header',
            'style' => 'display: block;'
        ]);
        $child->addChild(new Child('p', 'Paragraph'));
        $this->assertStringContainsString('<h1 id="header" style="display: block;">', (string)$child);
        $this->assertStringContainsString('<p>Paragraph</p>', (string)$child);
    }

    public function testRenderChildrenFirst()
    {
        $child = new Child('h1', 'Header');
        $child->setChildrenFirst(true);
        $child->setIndent('    ');
        $child->setAttributes([
            'id'    => 'header',
            'style' => 'display: block;'
        ]);
        $child->addChild(new Child('p', 'Paragraph'));
        $this->assertStringContainsString('<h1 id="header" style="display: block;">', (string)$child);
        $this->assertStringContainsString('<p>Paragraph</p>', (string)$child);
    }

    public function testRenderChildrenFirstNoNodeValue()
    {
        $parent = new Child('div');
        $parent->setChildrenFirst(true);
        $parent->addChild(new Child('p', 'x'));
        $this->assertEquals("<div>\n    <p>x</p>\n</div>\n", $parent->render());
    }

    public function testRenderWithChildrenAndNoPreservedWhiteSpace()
    {
        $parent = new Child('div');
        $parent->preserveWhiteSpace(false);
        $parent->addChild(new Child('p', 'x'));
        $this->assertEquals("<div>    <p>x</p>\n</div>", $parent->render());
    }

    public function testRenderNoNodeValue()
    {
        $child = new Child('h1');
        $this->assertEquals("<h1 />\n", (string)$child);
    }

    public function testGetNodeContent()
    {
        $parent = new Child('html');

        $child = new Child('head');
        $parent->addChild($child);

        $parent = $child;
        $child = new Child('title', 'Hello World');
        $parent->addChild($child);

        $parent = $parent->getParent();
        $child = new Child('body');
        $parent->addChild($child);

        $parent = $child;
        $child = new Child('h1', 'hello world');
        $parent->addChild($child);

        // next (sibling)
        $child = new Child('p', 'some text');
        $parent->addChild($child);

        // next (sibling)
        $child = new Child('p');
        $child->addChild(new Child('#text', 'some ', ['whitespace' => true]));
        $child->addChild(new Child('strong', 'more', ['whitespace' => true]));
        $child->addChild(new Child('#text', ' text ', ['whitespace' => true]));
        $parent->addChild($child);

        while (null !== $parent->getParent()) {
            $parent = $parent->getParent();
        }

        $body = $parent->getChild(1);
        $content = $body->getNodeContent();
        $this->assertStringContainsString('<strong>more</strong>', $content);
        $this->assertStringNotContainsString('<body', $content);
    }

    public function testGetTextContent()
    {
        $parent = new Child('html');

        $child = new Child('head');
        $parent->addChild($child);

        $parent = $child;
        $child = new Child('title', 'Hello World');
        $parent->addChild($child);

        $parent = $parent->getParent();
        $child = new Child('body');
        $parent->addChild($child);

        $parent = $child;
        $child = new Child('h1', 'hello world');
        $parent->addChild($child);

        // next (sibling)
        $child = new Child('p', 'some text');
        $parent->addChild($child);

        // next (sibling)
        $child = new Child('p');
        $child->addChild(new Child('#text', 'some ', ['whitespace' => true]));
        $child->addChild(new Child('strong', 'more', ['whitespace' => true]));
        $child->addChild(new Child('#text', ' text ', ['whitespace' => true]));
        $parent->addChild($child);

        while (null !== $parent->getParent()) {
            $parent = $parent->getParent();
        }

        $body = $parent->getChild(1);
        $content = $body->getTextContent();
        $this->assertStringContainsString('more', $content);
        $this->assertStringNotContainsString('<h1>', $content);
    }

    public function testNodeWhiteSpace()
    {
        $child = new Child('note', '   Hello   ');
        $this->assertEquals('Hello', $child->getNodeContent(true));
    }

    public function testTextWhiteSpace()
    {
        $child = new Child('note', '   Hello   ');
        $this->assertEquals('Hello', $child->getTextContent(true));
    }

    public function testAddNodeValue()
    {
        $child = new Child('note', 'Hello');
        $child->addNodeValue(' World');
        $this->assertEquals('Hello World', $child->getNodeValue());
    }

    public function testAttributeValueIsEscaped()
    {
        $child = new Child('input', null, [
            'attributes' => ['value' => 'he said "hi"']
        ]);
        $this->assertStringContainsString('value="he said &quot;hi&quot;"', (string)$child);
    }

    public function testCData()
    {
        $child = new Child('note', "Here's some crazy TEXT!<br />");
        $child->setAsCData();

        $content = $child->render();
        $this->assertTrue($child->isCData());
        $this->assertStringContainsString('<![CDATA[', $content);
        $this->assertStringContainsString(']]>', $content);
    }

    public function testCDataRenderIsIdempotent()
    {
        $child = new Child('note', 'hello');
        $child->setAsCData();

        $first  = $child->render();
        $second = $child->render();
        $this->assertEquals($first, $second);
        $this->assertStringNotContainsString('<![CDATA[<![CDATA[', $second);
    }

    public function testRenderRecomputesIndentAtDifferentDepths()
    {
        $child = new Child('div', 'x');
        $depth0 = $child->render(0);
        $depth2 = $child->render(2);
        $this->assertFalse(str_starts_with($depth0, str_repeat('    ', 2)));
        $this->assertStringStartsWith(str_repeat('    ', 2), $depth2);
    }

    #[runInSeparateProcess]
    public function testRenderPreContentVerbatimInsideLayout()
    {
        $div = new Child('div');
        $pre = new Child('pre', "x\n");
        $pre->addChild(new Child('b', 'bold'));
        $pre->addChild(new Child('#text', "\ny"));
        $div->addChild($pre);
        $div->addChild(new Child('p', 'after'));
        $this->assertEquals(
            "<div>\n    <pre>x\n<b>bold</b>\ny</pre>\n    <p>after</p>\n</div>\n",
            $div->render()
        );
    }

    public function testRenderTextareaContentVerbatim()
    {
        $textarea = new Child('textarea', "line 1\n  line 2");
        $this->assertEquals("<textarea>line 1\n  line 2</textarea>\n", $textarea->render());
    }

    public function testRenderPreAddsNewlineWhenContentStartsWithOne()
    {
        $pre = new Child('pre', "\nblank first");
        $this->assertEquals("<pre>\n\nblank first</pre>\n", $pre->render());

        $pre = new Child('pre');
        $pre->addChild(new Child('#text', "\nx"));
        $pre->addChild(new Child('b', 'y'));
        $this->assertEquals("<pre>\n\nx<b>y</b></pre>\n", $pre->render());

        $textarea = new Child('textarea', "\nx");
        $this->assertEquals("<textarea>\n\nx</textarea>\n", $textarea->render());
    }

    public function testRenderPreWithoutLeadingNewlineUnchanged()
    {
        $pre = new Child('pre', 'x');
        $pre->addChild(new Child('#text', "\ny"));
        $this->assertEquals("<pre>x\ny</pre>\n", $pre->render());
        $this->assertEquals("x\ny", $pre->getNodeContent());
    }

    public function testOutput()
    {
        $child = new Child('h1', 'Header');
        ob_start();
        echo $child;
        $result = ob_get_clean();
        $this->assertStringContainsString('<h1>Header</h1>', $result);
    }

}
