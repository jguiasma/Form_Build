<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE form_fields MODIFY COLUMN type ENUM(
            'text','textarea','number','email','password','select','radio',
            'checkbox','date','file','submit','button','signature','phone','divider',
            'rating','url','location','voice','payment','spacer','grouped',
            'slider','matrix'
        ) NOT NULL");

        DB::table('form_fields')
            ->where('type', 'submit')
            ->update(['type' => 'button']);

        DB::table('form_fields')
            ->where('type', 'button')
            ->where('is_palette_component', true)
            ->where('label', 'Submit Button')
            ->update(['label' => 'Button']);

        DB::statement("ALTER TABLE form_fields MODIFY COLUMN type ENUM(
            'text','textarea','number','email','password','select','radio',
            'checkbox','date','file','button','signature','phone','divider',
            'rating','url','location','voice','payment','spacer','grouped',
            'slider','matrix'
        ) NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE form_fields MODIFY COLUMN type ENUM(
            'text','textarea','number','email','password','select','radio',
            'checkbox','date','file','submit','button','signature','phone','divider',
            'rating','url','location','voice','payment','spacer','grouped',
            'slider','matrix'
        ) NOT NULL");

        DB::table('form_fields')
            ->where('type', 'button')
            ->update(['type' => 'submit']);

        DB::table('form_fields')
            ->where('type', 'submit')
            ->where('is_palette_component', true)
            ->where('label', 'Button')
            ->update(['label' => 'Submit Button']);

        DB::statement("ALTER TABLE form_fields MODIFY COLUMN type ENUM(
            'text','textarea','number','email','password','select','radio',
            'checkbox','date','file','submit','signature','phone','divider',
            'rating','url','location','voice','payment','spacer','grouped',
            'slider','matrix'
        ) NOT NULL");
    }
};
