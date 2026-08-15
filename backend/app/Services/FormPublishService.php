<?php

namespace App\Services;

use App\Models\Form;
use App\Models\FormVersion;
use Illuminate\Support\Str;

class FormPublishService
{
   public function publish(Form $form): FormVersion
{
    $form->load(['creator', 'type', 'steps.fields.options']); //ychargi kol chy

    $lastVersion = (int) $form->versions()->max('version');

    $shareLink = $form->versions()
        ->whereNotNull('share_link')
        ->oldest()
        ->value('share_link') ?: Str::slug($form->title) . '-' . Str::random(6);

    $schema = $this->buildSchema($form);
    $schema['status'] = 'published';
    $schema['published_at'] = now()->toISOString();

    return FormVersion::create([
        'form_id' => $form->id,
        'version' => (string) ($lastVersion + 1),
        'schema' => $schema,
        'share_link' => $shareLink,
    ]);
}


    private function buildSchema(Form $form): array // tranformer en tableau  yekhdhou l schema
    {
        return $form->toArray();
    }
}
