<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetCareerProfile;
use App\Mcp\Tools\ListVersions;
use App\Mcp\Tools\RemoveExperience;
use App\Mcp\Tools\ReorderProjects;
use App\Mcp\Tools\RestoreVersion;
use App\Mcp\Tools\SaveExperience;
use App\Mcp\Tools\SaveProject;
use App\Mcp\Tools\SetBackground;
use App\Mcp\Tools\SetSkills;
use App\Mcp\Tools\UpdateBasics;
use Laravel\Mcp\Server;

class CareerServer extends Server
{
    protected string $name = 'LaravelCV';

    protected string $version = '1.0.0';

    protected string $instructions = <<<'MARKDOWN'
        This server reads and edits the signed-in user's own résumé and portfolio on LaravelCV.

        - Call get_career_profile first; it returns the current content and the ids.
        - Write in the language the résumé already uses (usually Traditional Chinese, Taiwan).
        - Employers read this. Use only facts from the profile or from the user. Never invent employers, dates, numbers or results; ask when something is missing.
        - Changes are live as soon as a tool succeeds. Every change is saved as a version, so list_versions and restore_version can undo it.
        - Whether the résumé is public can only be changed by the user on the website.
        MARKDOWN;

    /** @var array<int, class-string<Server\Tool>> */
    protected array $tools = [
        GetCareerProfile::class,
        UpdateBasics::class,
        SetSkills::class,
        SaveExperience::class,
        RemoveExperience::class,
        SetBackground::class,
        SaveProject::class,
        ReorderProjects::class,
        ListVersions::class,
        RestoreVersion::class,
    ];
}
