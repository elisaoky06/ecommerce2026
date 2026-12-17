<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Admin: validation and saving for categories, brands and vehicle makes/models.
 * Each method returns an array of field errors (empty on success).
 */

declare(strict_types=1);

final class AdminCatalogController
{
    public const CATEGORY_ICONS = [
        'brake' => 'Brakes', 'suspension' => 'Suspension', 'engine' => 'Engine', 'filter' => 'Filter',
        'oil' => 'Oil', 'battery' => 'Battery', 'light' => 'Lighting', 'tyre' => 'Tyre',
        'cooling' => 'Cooling', 'interior' => 'Interior', 'box' => 'Other',
    ];

    public function saveCategory(array $in, ?int $id): array
    {
        $categories = new Category();
        $v = new Validator($in);
        $v->required('name', 'Name')->length('name', 'Name', 2, 80)->length('description', 'Description', 0, 255);

        $slug = slugify(input_str($in, 'slug') !== '' ? input_str($in, 'slug') : $v->value('name'));
        if ($slug === '') {
            $v->add('slug', 'Enter a URL name using letters or numbers.');
        } elseif ($categories->slugTaken($slug, (int) $id)) {
            $v->add('slug', 'Another category already uses this URL name.');
        }

        $parentId = input_int($in, 'parent_id') ?: null;
        if ($parentId) {
            $parent = $categories->find($parentId);
            if (!$parent || $parent['parent_id'] !== null) {
                $v->add('parent_id', 'Choose a top-level category as the parent.');
            } elseif ($parentId === $id) {
                $v->add('parent_id', 'A category cannot be its own parent.');
            } elseif ($id && $categories->childCount($id) > 0) {
                $v->add('parent_id', 'This category has sub-categories, so it must stay top-level.');
            }
        }

        $icon = input_str($in, 'icon');
        if (!isset(self::CATEGORY_ICONS[$icon])) {
            $icon = 'box';
        }

        if ($v->fails()) {
            return $v->errors();
        }
        $categories->save($id, [
            'parent_id'   => $parentId,
            'name'        => $v->value('name'),
            'slug'        => $slug,
            'description' => $v->value('description') ?: null,
            'icon'        => $icon,
            'sort_order'  => max(0, min(999, input_int($in, 'sort_order'))),
            'is_active'   => empty($in['is_active']) ? 0 : 1,
        ]);
        return [];
    }

    public function saveBrand(array $in, ?int $id): array
    {
        $brands = new Brand();
        $v = new Validator($in);
        $v->required('name', 'Name')->length('name', 'Name', 2, 80)->length('country', 'Country', 0, 60);
        $slug = slugify($v->value('name'));
        if (!isset($v->errors()['name']) && ($brands->taken('name', $v->value('name'), (int) $id) || $brands->taken('slug', $slug, (int) $id))) {
            $v->add('name', 'A brand with this name already exists.');
        }
        if ($v->fails()) {
            return $v->errors();
        }
        $brands->save($id, [
            'name'      => $v->value('name'),
            'slug'      => $slug,
            'country'   => $v->value('country') ?: null,
            'is_oem'    => empty($in['is_oem']) ? 0 : 1,
            'is_active' => empty($in['is_active']) ? 0 : 1,
        ]);
        return [];
    }

    public function saveMake(array $in, ?int $id): array
    {
        $catalog = new VehicleCatalog();
        $v = new Validator($in);
        $v->required('name', 'Make')->length('name', 'Make', 2, 80);
        if (!isset($v->errors()['name']) && $catalog->makeTaken($v->value('name'), (int) $id)) {
            $v->add('name', 'This make already exists.');
        }
        if ($v->fails()) {
            return $v->errors();
        }
        $catalog->saveMake($id, $v->value('name'), max(0, min(999, input_int($in, 'sort_order'))), !empty($in['is_active']));
        return [];
    }

    public function saveModel(array $in, ?int $id): array
    {
        $catalog = new VehicleCatalog();
        $v = new Validator($in);
        $v->required('name', 'Model')->length('name', 'Model', 1, 80);

        $makeId = input_int($in, 'make_id');
        if (!$makeId || !$catalog->findMake($makeId)) {
            $v->add('make_id', 'Choose a make.');
        }
        $maxYear = (int) date('Y') + 1;
        $from = input_int($in, 'year_start');
        $to = input_str($in, 'year_end') === '' ? null : input_int($in, 'year_end');
        if ($from < 1950 || $from > $maxYear) {
            $v->add('year_start', "Enter a year between 1950 and {$maxYear}.");
        }
        if ($to !== null && ($to < $from || $to > $maxYear)) {
            $v->add('year_end', 'Must be after the first year, or empty if still in production.');
        }
        if (!isset($v->errors()['name']) && $makeId && $catalog->modelTaken($makeId, $v->value('name'), (int) $id)) {
            $v->add('name', 'This make already has a model with that name.');
        }
        if ($v->fails()) {
            return $v->errors();
        }
        $catalog->saveModel($id, $makeId, $v->value('name'), $from, $to, !empty($in['is_active']));
        return [];
    }
}
