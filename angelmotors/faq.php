<?php
require_once __DIR__ . '/settings/core.php';

$groups = (new Faq())->grouped();

// Structured data so search engines can show the questions in results.
$schema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => []];
foreach ($groups as $items) {
    foreach ($items as $f) {
        $schema['mainEntity'][] = ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]];
    }
}

view('faq', [
    'title'           => 'Frequently asked questions',
    'nav'             => 'faq',
    'metaDescription' => 'Answers about ordering car parts, delivery, payment, vehicle fitment, servicing and returns at AngelMotors.',
    'groups'          => $groups,
    'schema'          => $schema,
]);
