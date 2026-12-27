<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         0.1.0
 * @license       https://www.opensource.org/licenses/mit-license.php MIT License
 */
namespace Bake\Test\TestCase\View\Helper;

use Bake\Test\App\Model\Enum\BakeUserStatus;
use Bake\Test\App\Model\Table\BakeArticlesTable;
use Bake\View\BakeView;
use Bake\View\Helper\BakeHelper;
use BakeTest\Model\Table\AuthorsTable;
use Cake\Database\Type\EnumType;
use Cake\Http\Response;
use Cake\Http\ServerRequest as Request;
use Cake\TestSuite\TestCase;

/**
 * BakeViewTest class
 */
class BakeHelperTest extends TestCase
{
    /**
     * fixtures
     *
     * Don't sort this list alphabetically - otherwise there are table constraints
     * which fail when using postgres
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'plugin.Bake.BakeArticles',
        'plugin.Bake.BakeComments',
        'plugin.Bake.BakeArticlesBakeTags',
        'plugin.Bake.BakeTags',
        'plugin.Bake.Users',
    ];

    /**
     * @var BakeView
     */
    protected $View;

    /**
     * @var BakeHelper
     */
    protected $BakeHelper;

    /**
     * setUp method
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $request = new Request();
        $response = new Response();
        $this->View = new BakeView($request, $response);
        $this->BakeHelper = new BakeHelper($this->View);
    }

    /**
     * tearDown method
     *
     * @return void
     */
    protected function tearDown(): void
    {
        parent::tearDown();
        unset($this->BakeHelper);
    }

    /**
     * test extracting aliases and filtering the hasMany aliases correctly based on belongsToMany
     *
     * @return void
     */
    public function testAliasExtractorFilteredHasMany(): void
    {
        $table = $this->getTableLocator()->get('Articles', [
            'className' => '\Bake\Test\App\Model\Table\ArticlesTable',
        ]);
        $this->BakeHelper = $this->getMockBuilder('Bake\View\Helper\BakeHelper')
            ->disableOriginalConstructor()
            ->onlyMethods(['_filterHasManyAssociationsAliases'])
            ->getMock();
        $this->BakeHelper->expects($this->once())
            ->method('_filterHasManyAssociationsAliases')
            ->with($table, ['ArticlesTags']);
        $result = $this->BakeHelper->aliasExtractor($table, 'HasMany');
        $this->assertEmpty($result);
    }

    /**
     * test extracting belongsTo
     *
     * @return void
     */
    public function testAliasExtractorBelongsTo(): void
    {
        $table = $this->getTableLocator()->get('Articles', [
            'className' => '\Bake\Test\App\Model\Table\ArticlesTable',
        ]);
        $result = $this->BakeHelper->aliasExtractor($table, 'BelongsTo');
        $expected = ['authors'];
        $this->assertSame($expected, $result);
    }

    /**
     * test extracting belongsToMany
     *
     * @return void
     */
    public function testAliasExtractorBelongsToMany(): void
    {
        $table = $this->getTableLocator()->get('Articles', [
            'className' => '\Bake\Test\App\Model\Table\ArticlesTable',
        ]);
        $result = $this->BakeHelper->aliasExtractor($table, 'BelongsToMany');
        $expected = ['tags'];
        $this->assertSame($expected, $result);
    }

    /**
     * test escapeArgument with integers and strings
     *
     * @return void
     */
    public function testEscapeArguments(): void
    {
        $arguments = [
            100,
            "foo 'bar'",
            'foo "bar"',
        ];
        $result = $this->BakeHelper->escapeArguments($arguments);
        $expected = [
            100,
            "'foo \'bar\''",
            "'foo \"bar\"'",
        ];
        $this->assertSame($expected, $result);
    }

    public function testConcat(): void
    {
        $statements = [
            'use Cake\ORM\Query\SelectQuery;',
            'use RuntimeException as MyException;',
            '',
        ];
        $code = $this->BakeHelper->concat("\n", $statements);
        $this->assertSame(
            <<<'PARSE'
use Cake\ORM\Query\SelectQuery;
use RuntimeException as MyException;
PARSE
            ,
            $code,
        );

        $code = $this->BakeHelper->concat("\n", $statements, "\n", "\n");
        $this->assertSame(
            <<<'PARSE'

use Cake\ORM\Query\SelectQuery;
use RuntimeException as MyException;

PARSE
            ,
            $code,
        );
    }

    public function testHasPlugin(): void
    {
        $this->assertTrue($this->BakeHelper->hasPlugin('Bake'));
        $this->assertFalse($this->BakeHelper->hasPlugin('DebugKit'));
    }

    public function testEnumSupportsLabel(): void
    {
        $table = $this->fetchTable('BakeUsers');
        $schema = $table->getSchema();
        $schema->setColumnType('status', EnumType::from(BakeUserStatus::class));

        $this->assertTrue($this->BakeHelper->enumSupportsLabel('status', $schema));
        $this->assertFalse($this->BakeHelper->enumSupportsLabel('username', $schema));
        $this->assertFalse($this->BakeHelper->enumSupportsLabel('does_not_exist', $schema));
    }

    public function testPatchEntityOptions(): void
    {
        $table = $this->fetchTable(BakeArticlesTable::class);
        $res = $this->BakeHelper->patchEntityOptions($table);
        $this->assertArrayHasKey('associated', $res);
        $this->assertArrayHasKey('BakeTags', $res['associated']);
        $this->assertCount(1, $res['associated']);
        $this->assertEquals(['onlyIds' => true], $res['associated']['BakeTags']);

        $table = $this->fetchTable(AuthorsTable::class);
        $res = $this->BakeHelper->patchEntityOptions($table);
        $this->assertEmpty($res);
    }
}
