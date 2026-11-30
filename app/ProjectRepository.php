<?php
/**
 * Projects ("Work We're Proud Of"): public queries and the admin save helpers.
 * Tables: projects, project_categories, project_products (app/schema/projects_db.php).
 */
declare(strict_types=1);

final class ProjectRepository
{
    public const STATUSES = ['published' => 'Published', 'draft' => 'Draft (hidden)'];

    /* ------------------------------------------------------------------
     *  Website
     * ------------------------------------------------------------------ */

    /** Active categories that have at least one published project (for the filter tabs). */
    public static function usedCategories(): array
    {
        return Database::all(
            "SELECT c.* FROM project_categories c
             WHERE c.is_active = 1 AND EXISTS (SELECT 1 FROM projects p WHERE p.category_id = c.id AND p.status = 'published')
             ORDER BY c.sort_order, c.name"
        );
    }

    /** One page of published projects, optionally in one category. Returns [rows, total]. */
    public static function listing(?int $categoryId, int $page, int $perPage): array
    {
        $where = "p.status = 'published'";
        $args = [];
        if ($categoryId) {
            $where .= ' AND p.category_id = ?';
            $args[] = $categoryId;
        }
        $total = (int)Database::value("SELECT COUNT(*) FROM projects p WHERE $where", $args);
        $rows = Database::all(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                    (SELECT COUNT(*) FROM project_products pp JOIN products pr ON pr.id = pp.product_id AND pr.status = 'published'
                     WHERE pp.project_id = p.id) AS product_count
             FROM projects p LEFT JOIN project_categories c ON c.id = p.category_id AND c.is_active = 1
             WHERE $where ORDER BY p.sort_order, p.id DESC
             LIMIT " . (int)$perPage . ' OFFSET ' . max(0, ($page - 1) * $perPage),
            $args
        );
        return [$rows, $total];
    }

    /** A published project by its web name (used by the "View Products" filter). */
    public static function publishedBySlug(string $slug): ?array
    {
        return Database::one("SELECT id, name, slug FROM projects WHERE slug = ? AND status = 'published'", [$slug]) ?: null;
    }

    /* ------------------------------------------------------------------
     *  CMS
     * ------------------------------------------------------------------ */

    public static function categories(bool $activeOnly = false): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id) AS project_count FROM project_categories c'
            . ($activeOnly ? ' WHERE c.is_active = 1' : '') . ' ORDER BY c.sort_order, c.name'
        );
    }

    public static function productIds(int $projectId): array
    {
        return array_map('intval', array_column(
            Database::all('SELECT product_id FROM project_products WHERE project_id = ? ORDER BY sort_order, product_id', [$projectId]),
            'product_id'
        ));
    }

    /** Replace the products linked to a project (keeps the given order). */
    public static function setProducts(int $projectId, array $productIds): void
    {
        Database::run('DELETE FROM project_products WHERE project_id = ?', [$projectId]);
        $i = 0;
        foreach (array_unique(array_filter(array_map('intval', $productIds))) as $pid) {
            if (Database::value('SELECT id FROM products WHERE id = ?', [$pid])) {
                Database::run('INSERT INTO project_products (project_id, product_id, sort_order) VALUES (?, ?, ?)', [$projectId, $pid, ++$i]);
            }
        }
    }

    /** URL-safe, unique web name. */
    public static function uniqueSlug(string $table, string $text, int $ignoreId = 0): string
    {
        $base = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower((string)iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text))), '-') ?: 'item';
        $base = substr($base, 0, 120);
        $slug = $base;
        for ($n = 2; Database::value("SELECT id FROM $table WHERE slug = ? AND id <> ?", [$slug, $ignoreId]); $n++) {
            $slug = $base . '-' . $n;
        }
        return $slug;
    }
}
