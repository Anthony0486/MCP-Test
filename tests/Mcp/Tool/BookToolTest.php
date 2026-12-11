<?php

namespace App\Tests\Mcp\Tool;

use App\DTO\BookSearchCriteria;
use App\Entity\Book;
use App\Entity\Category;
use App\Entity\User;
use App\Mcp\Tool\BookTool;
use App\Repository\BookRepository;
use PHPUnit\Framework\TestCase;

final class BookToolTest extends TestCase
{
    public function testSearchBooksBuildsCriteriaAndProjectsBook(): void
    {
        // Arrange
        $thriller = (new Category())->setName('Thriller');
        $polar = (new Category())->setName('Polar');
        $duplicateThriller = (new Category())->setName('Thriller');

        $book = (new Book())
            ->setTitle('Holly')
            ->setAuthor('Stephen King')
            ->setPublishAt(new \DateTimeImmutable('2023-09-05'))
            ->setResume('Résumé interne non exposé')
            ->setCover('holly.jpg')
            ->setUser(new User())
            ->addCategory($thriller)
            ->addCategory($polar)
            ->addCategory($duplicateThriller);

        $repository = $this->createMock(BookRepository::class);
        $repository
            ->expects(self::once())
            ->method('searchWithCategories')
            ->with(self::callback(static fn (BookSearchCriteria $criteria): bool => 'Holly' === $criteria->title
                && 'Stephen King' === $criteria->author
                && 'Polar' === $criteria->category
                && 2011 === $criteria->yearFrom
                && 2023 === $criteria->yearTo
                && 5 === $criteria->limit
            ))
            ->willReturn([$book]);

        $tool = new BookTool($repository);

        // Act
        $result = $tool->searchBooks(
            title: ' Holly ',
            author: 'Stephen King',
            category: 'Polar',
            yearFrom: 2011,
            yearTo: 2023,
            limit: 5,
        );

        // Assert
        self::assertSame([
            [
                'id' => null,
                'title' => 'Holly',
                'author' => 'Stephen King',
                'year' => 2023,
                'categories' => ['Polar', 'Thriller'],
            ],
        ], $result);
    }

    public function testSearchBooksHandlesBookWithoutPublishDateOrCategories(): void
    {
        // Arrange
        $book = (new Book())
            ->setTitle('Sans date')
            ->setAuthor('Auteur inconnu');

        $repository = $this->createMock(BookRepository::class);
        $repository
            ->expects(self::once())
            ->method('searchWithCategories')
            ->willReturn([$book]);

        $tool = new BookTool($repository);

        // Act
        $result = $tool->searchBooks(limit: 1);

        // Assert
        self::assertSame([
            [
                'id' => null,
                'title' => 'Sans date',
                'author' => 'Auteur inconnu',
                'year' => null,
                'categories' => [],
            ],
        ], $result);
    }

    public function testSearchBooksReturnsEmptyArrayWhenNoBookMatches(): void
    {
        // Arrange
        $repository = $this->createMock(BookRepository::class);
        $repository
            ->expects(self::once())
            ->method('searchWithCategories')
            ->with(self::callback(static fn (BookSearchCriteria $criteria): bool => null === $criteria->title
                && null === $criteria->author
                && null === $criteria->category
                && null === $criteria->yearFrom
                && null === $criteria->yearTo
                && 10 === $criteria->limit
            ))
            ->willReturn([]);

        $tool = new BookTool($repository);

        // Act
        $result = $tool->searchBooks();

        // Assert
        self::assertSame([], $result);
    }
}
