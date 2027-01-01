<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetCareerProfile;
use App\Mcp\Tools\GetMemories;
use App\Mcp\Tools\ListVersions;
use App\Mcp\Tools\RemoveExperience;
use App\Mcp\Tools\ReorderProjects;
use App\Mcp\Tools\RestoreVersion;
use App\Mcp\Tools\SaveExperience;
use App\Mcp\Tools\SaveMemory;
use App\Mcp\Tools\SaveProject;
use App\Mcp\Tools\SetBackground;
use App\Mcp\Tools\SetSkills;
use App\Mcp\Tools\UpdateBasics;
use Laravel\Mcp\Server;

class CareerServer extends Server
{
    protected string $name = 'LaravelCV';

    protected string $version = '1.1.0';

    protected string $instructions = <<<'MARKDOWN'
        This server reads and edits the signed-in user's own résumé and portfolio on LaravelCV.

        - Call get_career_profile first; it returns the current content and the ids.
        - Write in the language the résumé already uses (usually Traditional Chinese, Taiwan).
        - Employers read this. Use only facts from the profile or from the user. Never invent employers, dates, numbers or results; ask when something is missing.
        - Changes are live as soon as a tool succeeds. Every change to the résumé or portfolio is saved as a version, so list_versions and restore_version can undo it.
        - get_memories and save_memory hold what the résumé does not show: prepared answers to common interview questions and other notes. An AI on the site uses them to answer interviewers, so interviewers may be told anything in them.
        - To fill them in, use what you already remember about the user's work from your own memory or earlier conversations, then ask for what is missing. Show the user the text and get their agreement before you save: notes have no version history. Write answers in the first person. Leave out an employer's confidential details and private matters such as health, family or finances.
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
        GetMemories::class,
        SaveMemory::class,
    ];
}
