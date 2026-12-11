<?php

namespace App\Tests\Mcp\Tool;

use App\Entity\Category;
use App\Mcp\Tool\CategoryTool;
use PHPUnit\Framework\TestCase;
use App\Repository\CategoryRepository;



final class CategoryToolTest extends TestCase
{
    public function testfindCategoryOrderAlphabetical(): void
    {
        // Arrange
        $first = (new Category())->setName('Fantasy');
        $second = (new Category())->setName('Science-Fiction');

        $repository = $this->createMock(CategoryRepository::class);
        $repository
            ->expects(self::once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([$first, $second]);
        $tool = new CategoryTool($repository);
        // Act
        $result = $tool->listCategories();
        // Assert
        self::assertSame([
            ['id' => null, 'name' => 'Fantasy'],
            ['id' => null, 'name' => 'Science-Fiction'],
        ], $result);
    }
    public function testListCategoriesReturnsEmptyArrayWhenCatalogueIsEmpty(): void
    {
        // Arrange
        $repository = $this->createMock(CategoryRepository::class);
        $repository
            ->expects(self::once())
            ->method('findAllCategoryOrderAlphabetical')
            ->with('ASC')
            ->willReturn([]);

        $tool = new CategoryTool($repository);

        // Act
        $result = $tool->listCategories();

        // Assert
        self::assertSame([], $result);
    }
}
