<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * op: save (create/update a profile, optional photo upload) | delete
 */
require_once __DIR__ . '/../settings/admin_guard.php';

$team = new TeamMember();
$id = input_int($_POST, 'id') ?: null;
if ($id && !$team->find($id)) {
    flash('error', 'Team member not found.');
    redirect('views/admin/admin_team.php');
}

if ($op === 'delete' && $id) {
    if ($photo = $team->delete($id)) {
        ImageUpload::delete($photo);
    }
    flash('success', 'Team member removed.');
    redirect('views/admin/admin_team.php');
}

if ($op !== 'save') {
    http_response_code(400);
    exit('Unknown action.');
}

$v = new Validator($_POST);
$v->required('name', 'Name')->length('name', 'Name', 2, 100)->name('name', 'Name')
  ->required('role', 'Role')->length('role', 'Role', 2, 100)
  ->length('bio', 'Bio', 0, 600)->length('specialties', 'Specialties', 0, 255);

$years = input_str($_POST, 'years_experience');
if ($years !== '' && filter_var($years, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 60]]) === false) {
    $v->add('years_experience', 'Enter a number between 0 and 60.');
}

// Social links must be real http(s) URLs (blocks javascript: and similar).
$urls = [];
foreach (['facebook_url', 'instagram_url', 'linkedin_url'] as $k) {
    $u = input_str($_POST, $k);
    if ($u !== '' && (!filter_var($u, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $u) || strlen($u) > 255)) {
        $v->add($k, 'Enter a full link starting with https://');
    }
    $urls[$k] = $u !== '' ? $u : null;
}

// Validate the photo before saving anything else.
$photoFile = $_FILES['photo'] ?? null;
$newPhoto = null;
if ($photoFile && ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE && !$v->fails()) {
    try {
        $newPhoto = ImageUpload::store($photoFile, 'uploads/team');
    } catch (RuntimeException $e) {
        $v->add('photo', $e->getMessage());
    }
}

if ($v->fails()) {
    remember_input($_POST);
    set_errors($v->errors());
    flash('error', 'Please fix the highlighted fields.');
    redirect('views/admin/admin_team.php?' . ($id ? 'edit=' . $id : 'new=1') . '#form');
}

$savedId = $team->save($id, [
    'name'             => $v->value('name'),
    'role'             => $v->value('role'),
    'bio'              => $v->value('bio') ?: null,
    'specialties'      => $v->value('specialties') ?: null,
    'years_experience' => $years !== '' ? (int) $years : null,
    'facebook_url'     => $urls['facebook_url'],
    'instagram_url'    => $urls['instagram_url'],
    'linkedin_url'     => $urls['linkedin_url'],
    'is_lead'          => empty($_POST['is_lead']) ? 0 : 1,
    'sort_order'       => max(0, min(999, input_int($_POST, 'sort_order'))),
    'is_active'        => empty($_POST['is_active']) ? 0 : 1,
]);

if ($newPhoto) {
    if ($old = $team->setPhoto($savedId, $newPhoto)) {
        ImageUpload::delete($old);
    }
} elseif (!empty($_POST['remove_photo']) && ($old = $team->setPhoto($savedId, null))) {
    ImageUpload::delete($old);
}

clear_old_input();
flash('success', $id ? 'Profile saved.' : 'Team member added.');
redirect('views/admin/admin_team.php');
