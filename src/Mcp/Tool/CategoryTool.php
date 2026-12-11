<?php

namespace App\Mcp\Tool;

use Mcp\Capability\Attribute\McpTool;
use Mcp\Capability\Attribute\Schema;
use Mcp\Schema\ToolAnnotations;
use App\Repository\CategoryRepository;
use App\Entity\Category;

// TP 2 : injecter CategoryRepository, déclarer le Tool et projeter les données.
// Ne pas ajouter au registre avant d'avoir une méthode fonctionnelle.
final class CategoryTool
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    ) {
    }
    /**
     * Liste les catégories du catalogue par ordre alphabétique croissant.*/
    #[McpTool(
        name: 'list_categories',
        annotations: new ToolAnnotations(
            readOnlyHint: true,
            destructiveHint: false,
            openWorldHint: false,
        ),
    )]
    #[Schema(additionalProperties: false)]
    public function listCategories(): array
    {
        return array_map(
            static fn(Category $category): array => [
                'id' => $category->getId(),
                'name' => $category->getName(),
            ],
            $this->categoryRepository->findAllCategoryOrderAlphabetical('ASC'),
        );
    }
}
