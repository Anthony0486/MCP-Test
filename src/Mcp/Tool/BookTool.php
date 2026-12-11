<?php

namespace App\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;
use App\Repository\BookRepository;
use App\DTO\BookSearchCriteria;
use App\Entity\Book;

// TP 3 : réutiliser BookSearchCriteria et BookRepository.
// TP 4 : compléter le contrat JSON Schema et les erreurs contrôlées.
// Ne pas ajouter au registre avant d'avoir une méthode fonctionnelle.
final class BookTool
{
    public function __construct(
        private BookRepository $bookRepository,
    ) {
    }

    /**
     * Recherche dans les livre avec les critères : titre, auteur, categorie, année de sortie min/max, triés par année décroissante, puis titre et identifiant croissants. Renvoi un maximum de 50 éléments.
     * @param string|null $title Titre ou partie du titre
     * @param string|null $author Auteur ou partie du nom
     * @param string|null $category Nom exact d'une catégorie (voir list_categories)
     * @param int|null $yearFrom Année minimale inclusive (1000 à 9998)
     * @param int|null $yearTo Année maximale inclusive (1000 à 9998)
     * @param int $limit Nombre maximal de livres (1 à 50, défaut 10)
     */
    #[McpTool(
        name: 'search_books',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function searchBooks(
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                ['type' => 'null'],
            ],
            'description' => 'Titre ou partie du titre',
        ])]
        ?string $title = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => 'Auteur ou partie du nom de l\'auteur',
        ])]
        ?string $author = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'string', 'minLength' => 1, 'maxLength' => 50],
                ['type' => 'null'],
            ],
            'description' => 'Nom exact de la catégorie',
        ])]
        ?string $category = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'integer', 'minimum' => BookSearchCriteria::MIN_YEAR, 'maximum' => BookSearchCriteria::MAX_YEAR],
                ['type' => 'null'],
            ],
            'description' => 'Année de publication minimale (inclusive)',
        ])]
        ?int $yearFrom = null,
        #[Schema(definition: [
            'anyOf' => [
                ['type' => 'integer', 'minimum' => BookSearchCriteria::MIN_YEAR, 'maximum' => BookSearchCriteria::MAX_YEAR],
                ['type' => 'null'],
            ],
            'description' => 'Année de publication maximale (inclusive)',
        ])]
        ?int $yearTo = null,
        #[Schema(minimum: 1, maximum: BookSearchCriteria::MAX_LIMIT, description: 'Nombre maximal de livres retournés')]
        int $limit = 10,
    ): array {
        $criteria = new BookSearchCriteria(
            title: $title,
            author: $author,
            category: $category,
            yearFrom: $yearFrom,
            yearTo: $yearTo,
            limit: $limit,
        );
        return array_map(
            static fn(Book $book): array => self::projectBook($book),
            $this->bookRepository->searchWithCategories($criteria),
        );
    }
    private static function projectBook(Book $book): array
    {
        $categories = [];
        foreach ($book->getCategories() as $category) {
            $name = $category->getName();
            if (null !== $name) {
                $categories[] = $name;
            }
        }

        $categories = array_unique($categories);
        sort($categories, \SORT_STRING);

        $publishAt = $book->getPublishAt();

        return [
            'id' => $book->getId(),
            'title' => $book->getTitle(),
            'author' => $book->getAuthor(),
            'year' => null !== $publishAt ? (int) $publishAt->format('Y') : null,
            'categories' => $categories,
        ];
    }
}
