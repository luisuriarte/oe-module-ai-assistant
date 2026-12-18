<?php
/**
 * Settings page template.
 *
 * Variables injected by SettingsController::renderForm():
 *   $csrf          string   CSRF token
 *   $current       array    Current setting values (encrypted values redacted)
 *   $keyStatus     array    ['openai_api_key'=>bool, ...]  — true if a key is saved
 *   $consentGiven  bool
 *   $message       string   Status message after POST
 *   $success       bool
 *   $webRoot       string
 *   $auditFailures int      Failed audit-table inserts (0 = audit trail is healthy)
 *
 * @package   OpenEMR
 * @subpackage AiAssistant
 */

use OpenEMR\Core\Header;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo xlt('AI Assistant Settings'); ?></title>
    <?php \OpenEMR\Core\Header::setupHeader(); ?>
    <style>
        .ai-settings-section {
            margin-bottom: 1.5rem;
        }
        .key-saved-badge {
            display: inline-block;
            padding: 0.1rem 0.5rem;
            background: #d4edda;
            color: #155724;
            border-radius: 3px;
            font-size: 0.8rem;
        }
        .consent-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
<div class="container-fluid mt-3">

    <h2><?php echo xlt('AI Assistant — Settings'); ?></h2>

    <?php if ($message !== ''): ?>
    <div class="alert alert-<?php echo $success ? 'success' : 'danger'; ?> alert-dismissible">
        <?php echo text($message); ?>
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
    <?php endif; ?>

    <?php if (!empty($auditFailures)): ?>
    <div class="alert alert-warning">
        <?php
        echo text(
            sprintf(
                xl('Audit log write failures: %s. Records for those operations were not saved. Schema upgrade may be pending.'),
                $auditFailures
            )
        );
        ?>
    </div>
    <?php endif; ?>

    <!-- Consent notice (must be acknowledged before first use) -->
    <?php if (!$consentGiven): ?>
    <div class="consent-box">
        <strong><?php echo xlt('Required: Data Consent Acknowledgement'); ?></strong>
        <p><?php echo xlt('By enabling the AI Assistant, you confirm that your clinic has:'); ?></p>
        <ul>
            <li><?php echo xlt('A legal basis for processing patient clinical data with a third-party AI provider.'); ?></li>
            <li><?php echo xlt('An appropriate patient consent process in place.'); ?></li>
        </ul>
        <p><?php echo xlt('Data categories sent to the provider: problem list, medications, allergies, SOAP note summaries, vitals summary, lab results (if enabled). No names, addresses, national IDs or insurance numbers are sent.'); ?></p>
        <p><em><?php echo xlt('Tick the checkbox in the form below to acknowledge.'); ?></em></p>
    </div>
    <?php endif; ?>

    <form method="POST" action="<?php echo attr($webRoot); ?>/interface/modules/custom_modules/oe-module-ai-assistant/moduleConfig.php">
        <input type="hidden" name="csrf_token_form" value="<?php echo attr($csrf); ?>">

        <!-- ==================== CONSENT ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('Legal Consent'); ?></div>
            <div class="card-body">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="consent_acknowledged"
                           id="consent_acknowledged" value="1"
                           <?php echo $consentGiven ? 'checked disabled' : ''; ?>>
                    <label class="form-check-label" for="consent_acknowledged">
                        <?php echo xlt('I confirm the clinic has a legal basis and patient consent process for AI-assisted processing.'); ?>
                    </label>
                </div>
            </div>
        </div>

        <!-- ==================== WHISPER SERVER ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('Whisper Transcription Server'); ?></div>
            <div class="card-body row">
                <div class="col-md-5 form-group">
                    <label for="whisper_url"><?php echo xlt('Server URL'); ?></label>
                    <input type="url" class="form-control" id="whisper_url" name="whisper_url"
                           value="<?php echo attr($current['whisper_url'] ?? 'http://127.0.0.1:8178'); ?>">
                </div>
                <div class="col-md-3 form-group">
                    <label for="whisper_timeout"><?php echo xlt('Timeout (s)'); ?></label>
                    <input type="number" class="form-control" id="whisper_timeout" name="whisper_timeout"
                           min="10" max="300"
                           value="<?php echo attr($current['whisper_timeout'] ?? '60'); ?>">
                </div>
                <div class="col-md-3 form-group">
                    <label for="whisper_max_audio_sec"><?php echo xlt('Max audio length (s)'); ?></label>
                    <input type="number" class="form-control" id="whisper_max_audio_sec" name="whisper_max_audio_sec"
                           min="30" max="600"
                           value="<?php echo attr($current['whisper_max_audio_sec'] ?? '180'); ?>">
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-test-whisper">
                        <?php echo xlt('Test Whisper Connection'); ?>
                    </button>
                    <span id="whisper-test-result" class="ml-2 font-weight-bold"></span>
                </div>
            </div>
        </div>

        <!-- ==================== MICROPHONE TEST ==================== -->
        <div class="ai-settings-section card" id="mic-test-card">
            <div class="card-header"><?php echo xlt('Microphone Test'); ?></div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    <?php echo xlt('Verifies that this browser captures your voice before you dictate. The audio is analyzed locally in the browser and is never uploaded from this panel.'); ?>
                </p>
                <div class="row align-items-end mb-2">
                    <div class="col-md-6 form-group mb-md-0">
                        <label for="mic_device_select"><?php echo xlt('Input device'); ?></label>
                        <div class="input-group">
                            <select class="form-control" id="mic_device_select"></select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary" id="btn-mic-refresh">
                                    <?php echo xlt('Refresh'); ?>
                                </button>
                            </div>
                        </div>
                        <small class="form-text text-muted" id="mic-device-hint">
                            <?php echo xlt('The selected device is remembered for AI dictation in this browser.'); ?>
                        </small>
                    </div>
                    <div class="col-md-6 form-group mb-md-0">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btn-mic-test-start">
                            <?php echo xlt('Start Microphone Test'); ?>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btn-mic-test-stop">
                            <?php echo xlt('Stop Test'); ?>
                        </button>
                        <span id="mic-test-status" class="ml-2 font-weight-bold"></span>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label for="mic-level-bar"><?php echo xlt('Live level'); ?></label>
                    <div class="progress" style="height: 1.25rem;">
                        <div class="progress-bar bg-secondary" id="mic-level-bar" role="progressbar"
                             aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="width: 0%;"></div>
                    </div>
                    <small class="form-text text-muted" id="mic-device-label"></small>
                </div>
            </div>
        </div>

        <!-- ==================== AI PROVIDER ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('AI Provider'); ?></div>
            <div class="card-body">
                <div class="form-group">
                    <label for="active_provider"><strong><?php echo xlt('Active Provider'); ?></strong></label>
                    <select class="form-control w-auto" id="active_provider" name="active_provider">
                        <?php foreach ([
                            'openai_compatible' => 'OpenAI-compatible (Ollama / Local)',
                            'mock'              => 'Mock (Offline Testing)',
                            'openai'            => 'OpenAI (Cloud)',
                            'anthropic'         => 'Anthropic',
                            'gemini'            => 'Google Gemini',
                            'grok'              => 'Grok (xAI)',
                            'zai'               => 'Z.ai (GLM)',
                        ] as $val => $label): ?>
                        <option value="<?php echo attr($val); ?>"
                            <?php echo ($current['active_provider'] ?? 'openai_compatible') === $val ? 'selected' : ''; ?>>
                            <?php echo text($label); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="alert alert-warning py-2 mb-3">
                    <i class="fa fa-exclamation-triangle mr-1"></i>
                    <strong><?php echo xlt('Important privacy notice:'); ?></strong>
                    <?php echo xlt('Free-tier API keys (such as Google AI Studio free tier) may allow the provider to review or use submitted content for model training. Free-tier keys must NEVER be used with real patient data. Use only paid/HIPAA/BAA enterprise tiers in production.'); ?>
                </div>

                <!-- OpenAI-compatible (Ollama / Local / Custom) -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-openai_compatible">
                    <legend class="w-auto px-2"><?php echo xlt('OpenAI-compatible (Ollama / Local)'); ?></legend>
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label><?php echo xlt('Base URL'); ?></label>
                            <input type="url" class="form-control" name="openai_compatible_base_url"
                                   value="<?php echo attr($current['openai_compatible_base_url'] ?? 'http://127.0.0.1:11434/v1'); ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="openai_compatible_model"
                                   value="<?php echo attr($current['openai_compatible_model'] ?? 'qwen2.5:0.5b'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Timeout (s)'); ?></label>
                            <input type="number" min="5" max="300" class="form-control" name="openai_compatible_timeout"
                                   value="<?php echo attr($current['openai_compatible_timeout'] ?? '60'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Temperature'); ?></label>
                            <input type="number" step="0.1" min="0" max="2" class="form-control" name="openai_compatible_temperature"
                                   value="<?php echo attr($current['openai_compatible_temperature'] ?? '0.2'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Max tokens'); ?></label>
                            <input type="number" min="256" max="16384" class="form-control" name="openai_compatible_max_tokens"
                                   value="<?php echo attr($current['openai_compatible_max_tokens'] ?? '2048'); ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>
                                <?php echo xlt('API Key (optional)'); ?>
                                <?php if (!empty($keyStatus['openai_compatible_api_key'])): ?>
                                <span class="key-saved-badge"><?php echo xlt('Key saved'); ?></span>
                                <?php endif; ?>
                            </label>
                            <input type="password" class="form-control" name="openai_compatible_api_key"
                                   placeholder="<?php echo attr(!empty($keyStatus['openai_compatible_api_key']) ? xlt('Leave blank to keep existing key') : xlt('Optional (leave blank for local Ollama)')); ?>"
                                   autocomplete="new-password">
                            <small class="form-text text-muted"><?php echo xlt('Optional; stored encrypted. Never stored in logs or sent to the browser.'); ?></small>
                        </div>
                        <div class="col-12 form-group">
                            <input type="hidden" name="openai_compatible_allow_remote" value="0">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="openai_compatible_allow_remote"
                                       name="openai_compatible_allow_remote" value="1"
                                       <?php echo ($current['openai_compatible_allow_remote'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="openai_compatible_allow_remote">
                                    <?php echo xlt('Allow remote endpoints (off by default — when off, only local/Docker/private hosts like http://127.0.0.1:11434/v1 are permitted)'); ?>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="openai_compatible_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="openai_compatible_prompt_extra" name="openai_compatible_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['openai_compatible_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="openai_compatible">
                        <?php echo xlt('Test OpenAI-compatible Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="openai_compatible"></span>
                </fieldset>

                <!-- Mock (Offline Testing) -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-mock">
                    <legend class="w-auto px-2"><?php echo xlt('Mock (Offline Testing)'); ?></legend>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="mock_model"
                                   value="<?php echo attr($current['mock_model'] ?? 'mock-clinical-v1'); ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="mock_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="mock_prompt_extra" name="mock_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['mock_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="mock">
                        <?php echo xlt('Test Mock Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="mock"></span>
                </fieldset>

                <!-- OpenAI-compatible (Cloud) -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-openai">
                    <legend class="w-auto px-2"><?php echo xlt('OpenAI-compatible'); ?></legend>
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label><?php echo xlt('Base URL'); ?></label>
                            <input type="url" class="form-control" name="openai_base_url"
                                   value="<?php echo attr($current['openai_base_url'] ?? 'https://api.openai.com/v1'); ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="openai_model"
                                   value="<?php echo attr($current['openai_model'] ?? 'gpt-4o'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Temperature'); ?></label>
                            <input type="number" step="0.1" min="0" max="2" class="form-control" name="openai_temperature"
                                   value="<?php echo attr($current['openai_temperature'] ?? '0.2'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Max tokens'); ?></label>
                            <input type="number" min="256" max="16384" class="form-control" name="openai_max_tokens"
                                   value="<?php echo attr($current['openai_max_tokens'] ?? '2048'); ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>
                                <?php echo xlt('API Key'); ?>
                                <?php if ($keyStatus['openai_api_key']): ?>
                                <span class="key-saved-badge"><?php echo xlt('Key saved'); ?></span>
                                <?php endif; ?>
                            </label>
                            <input type="password" class="form-control" name="openai_api_key"
                                   placeholder="<?php echo attr($keyStatus['openai_api_key'] ? xlt('Leave blank to keep existing key') : xlt('Enter API key')); ?>"
                                   autocomplete="new-password">
                            <small class="form-text text-muted"><?php echo xlt('Never stored in logs or sent to the browser.'); ?></small>
                        </div>
                        <div class="col-12 form-group">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="provider_allow_private_hosts"
                                       name="provider_allow_private_hosts" value="1"
                                       <?php echo ($current['provider_allow_private_hosts'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                <label class="form-check-label text-warning" for="provider_allow_private_hosts">
                                    <strong><?php echo xlt('Allow private/local network hosts (SSRF bypass — enable ONLY for local services like Ollama/LocalAI)'); ?></strong>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="openai_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="openai_prompt_extra" name="openai_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['openai_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="openai">
                        <?php echo xlt('Test OpenAI Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="openai"></span>
                </fieldset>

                <!-- Anthropic -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-anthropic">
                    <legend class="w-auto px-2"><?php echo xlt('Anthropic'); ?></legend>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="anthropic_model"
                                   value="<?php echo attr($current['anthropic_model'] ?? 'claude-opus-4-5'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Temperature'); ?></label>
                            <input type="number" step="0.1" min="0" max="1" class="form-control" name="anthropic_temperature"
                                   value="<?php echo attr($current['anthropic_temperature'] ?? '0.2'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Max tokens'); ?></label>
                            <input type="number" min="256" max="16384" class="form-control" name="anthropic_max_tokens"
                                   value="<?php echo attr($current['anthropic_max_tokens'] ?? '2048'); ?>">
                        </div>
                        <div class="col-md-5 form-group">
                            <label>
                                <?php echo xlt('API Key'); ?>
                                <?php if ($keyStatus['anthropic_api_key']): ?>
                                <span class="key-saved-badge"><?php echo xlt('Key saved'); ?></span>
                                <?php endif; ?>
                            </label>
                            <input type="password" class="form-control" name="anthropic_api_key"
                                   placeholder="<?php echo attr($keyStatus['anthropic_api_key'] ? xlt('Leave blank to keep existing key') : xlt('Enter API key')); ?>"
                                   autocomplete="new-password">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="anthropic_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="anthropic_prompt_extra" name="anthropic_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['anthropic_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="anthropic">
                        <?php echo xlt('Test Anthropic Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="anthropic"></span>
                </fieldset>

                <!-- Gemini -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-gemini">
                    <legend class="w-auto px-2"><?php echo xlt('Google Gemini'); ?></legend>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="gemini_model"
                                   value="<?php echo attr($current['gemini_model'] ?? 'gemini-3.8-flash'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Temperature'); ?></label>
                            <input type="number" step="0.1" min="0" max="1" class="form-control" name="gemini_temperature"
                                   value="<?php echo attr($current['gemini_temperature'] ?? '0.2'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Max tokens'); ?></label>
                            <input type="number" min="256" max="16384" class="form-control" name="gemini_max_tokens"
                                   value="<?php echo attr($current['gemini_max_tokens'] ?? '2048'); ?>">
                        </div>
                        <div class="col-md-5 form-group">
                            <label>
                                <?php echo xlt('API Key'); ?>
                                <?php if ($keyStatus['gemini_api_key']): ?>
                                <span class="key-saved-badge"><?php echo xlt('Key saved'); ?></span>
                                <?php endif; ?>
                            </label>
                            <input type="password" class="form-control" name="gemini_api_key"
                                   placeholder="<?php echo attr($keyStatus['gemini_api_key'] ? xlt('Leave blank to keep existing key') : xlt('Enter API key')); ?>"
                                   autocomplete="new-password">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="gemini_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="gemini_prompt_extra" name="gemini_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['gemini_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="gemini">
                        <?php echo xlt('Test Gemini Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="gemini"></span>
                </fieldset>

                <!-- Grok (xAI) -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-grok">
                    <legend class="w-auto px-2"><?php echo xlt('Grok (xAI)'); ?></legend>
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label><?php echo xlt('Base URL'); ?></label>
                            <input type="url" class="form-control" name="grok_base_url"
                                   value="<?php echo attr($current['grok_base_url'] ?? 'https://api.x.ai/v1'); ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="grok_model"
                                   value="<?php echo attr($current['grok_model'] ?? 'grok-4.7'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Temperature'); ?></label>
                            <input type="number" step="0.1" min="0" max="2" class="form-control" name="grok_temperature"
                                   value="<?php echo attr($current['grok_temperature'] ?? '0.2'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Max tokens'); ?></label>
                            <input type="number" min="256" max="16384" class="form-control" name="grok_max_tokens"
                                   value="<?php echo attr($current['grok_max_tokens'] ?? '2048'); ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>
                                <?php echo xlt('API Key'); ?>
                                <?php if ($keyStatus['grok_api_key']): ?>
                                <span class="key-saved-badge"><?php echo xlt('Key saved'); ?></span>
                                <?php endif; ?>
                            </label>
                            <input type="password" class="form-control" name="grok_api_key"
                                   placeholder="<?php echo attr($keyStatus['grok_api_key'] ? xlt('Leave blank to keep existing key') : xlt('Enter API key')); ?>"
                                   autocomplete="new-password">
                            <small class="form-text text-muted"><?php echo xlt('Never stored in logs or sent to the browser.'); ?></small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="grok_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="grok_prompt_extra" name="grok_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['grok_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="grok">
                        <?php echo xlt('Test Grok Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="grok"></span>
                </fieldset>

                <!-- Z.ai (GLM) -->
                <fieldset class="border p-2 mb-3 provider-fields" id="fields-zai">
                    <legend class="w-auto px-2"><?php echo xlt('Z.ai (GLM)'); ?></legend>
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label><?php echo xlt('Base URL'); ?></label>
                            <input type="url" class="form-control" name="zai_base_url"
                                   value="<?php echo attr($current['zai_base_url'] ?? 'https://api.z.ai/api/paas/v4'); ?>">
                        </div>
                        <div class="col-md-3 form-group">
                            <label><?php echo xlt('Model'); ?></label>
                            <input type="text" class="form-control" name="zai_model"
                                   value="<?php echo attr($current['zai_model'] ?? 'glm-4.5-flash'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Temperature'); ?></label>
                            <input type="number" step="0.1" min="0" max="2" class="form-control" name="zai_temperature"
                                   value="<?php echo attr($current['zai_temperature'] ?? '0.2'); ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label><?php echo xlt('Max tokens'); ?></label>
                            <input type="number" min="256" max="16384" class="form-control" name="zai_max_tokens"
                                   value="<?php echo attr($current['zai_max_tokens'] ?? '4096'); ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>
                                <?php echo xlt('API Key'); ?>
                                <?php if ($keyStatus['zai_api_key']): ?>
                                <span class="key-saved-badge"><?php echo xlt('Key saved'); ?></span>
                                <?php endif; ?>
                            </label>
                            <input type="password" class="form-control" name="zai_api_key"
                                   placeholder="<?php echo attr($keyStatus['zai_api_key'] ? xlt('Leave blank to keep existing key') : xlt('Enter API key')); ?>"
                                   autocomplete="new-password">
                            <small class="form-text text-muted"><?php echo xlt('Never stored in logs or sent to the browser.'); ?></small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="zai_prompt_extra"><?php echo xlt('Additional instructions for this provider (optional)'); ?></label>
                        <textarea class="form-control" id="zai_prompt_extra" name="zai_prompt_extra" rows="2" maxlength="2000"><?php echo text($current['zai_prompt_extra'] ?? ''); ?></textarea>
                        <small class="form-text text-muted">
                            <?php echo xlt('Appended after the section content guidance. These instructions never override the clinical safety rules.'); ?>
                        </small>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary btn-test-provider" data-provider="zai">
                        <?php echo xlt('Test Z.ai Connection'); ?>
                    </button>
                    <span class="provider-test-result ml-2" data-provider="zai"></span>
                </fieldset>
            </div>
        </div>

        <!-- ==================== CONTEXT OPTIONS ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('Patient Context Options'); ?></div>
            <div class="card-body row">
                <div class="col-md-3 form-group">
                    <label for="context_num_encounters"><?php echo xlt('Past encounters to include'); ?></label>
                    <input type="number" class="form-control" id="context_num_encounters"
                           name="context_num_encounters" min="1" max="20"
                           value="<?php echo attr($current['context_num_encounters'] ?? '5'); ?>">
                </div>
                <div class="col-md-3 form-group">
                    <label for="context_token_budget"><?php echo xlt('Context token budget'); ?></label>
                    <input type="number" class="form-control" id="context_token_budget"
                           name="context_token_budget" min="1000" max="32000" step="500"
                           value="<?php echo attr($current['context_token_budget'] ?? '4000'); ?>">
                </div>
                <div class="col-md-3 form-group">
                    <label for="output_language"><?php echo xlt('Output language'); ?></label>
                    <select class="form-control" id="output_language" name="output_language">
                        <option value="es" <?php echo ($current['output_language'] ?? 'es') === 'es' ? 'selected' : ''; ?>>Español</option>
                        <option value="en" <?php echo ($current['output_language'] ?? 'es') === 'en' ? 'selected' : ''; ?>>English</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label for="context_relative_dates"><?php echo xlt('Date formatting'); ?></label>
                    <select class="form-control" id="context_relative_dates" name="context_relative_dates">
                        <option value="0" <?php echo ($current['context_relative_dates'] ?? '0') === '0' ? 'selected' : ''; ?>><?php echo xlt('Absolute (YYYY-MM-DD)'); ?></option>
                        <option value="1" <?php echo ($current['context_relative_dates'] ?? '0') === '1' ? 'selected' : ''; ?>><?php echo xlt('Relative (e.g. hoy, hace 3 días)'); ?></option>
                    </select>
                </div>
                <div class="col-md-3 form-group d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="context_include_labs"
                               name="context_include_labs" value="1"
                               <?php echo ($current['context_include_labs'] ?? '0') === '1' ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="context_include_labs">
                            <?php echo xlt('Include recent lab results (off by default)'); ?>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== SOAP SECTION CONTENT GUIDANCE ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('SOAP Section Content Guidance'); ?></div>
            <div class="card-body">
                <div class="form-group">
                    <label for="soap_section_guidance"><?php echo xlt('Section content guidance'); ?></label>
                    <textarea class="form-control" id="soap_section_guidance" name="soap_section_guidance" rows="7" maxlength="2000"><?php echo text($current['soap_section_guidance'] ?? ''); ?></textarea>
                    <small class="form-text text-muted">
                        <?php echo xlt('Extra guidance sent with the SOAP draft prompt. Leave empty to use the built-in default shown below.'); ?>
                    </small>
                </div>
                <div class="form-group mb-0">
                    <label for="soap_section_guidance_default"><?php echo xlt('Built-in default (used when the field is empty)'); ?></label>
                    <textarea class="form-control" id="soap_section_guidance_default" rows="7" readonly><?php echo text($defaultSectionGuidance); ?></textarea>
                </div>
            </div>
        </div>

        <!-- ==================== FEATURES ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('Features'); ?></div>
            <div class="card-body">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="chat_enabled"
                           name="chat_enabled" value="1"
                           <?php echo ($current['chat_enabled'] ?? '0') === '1' ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="chat_enabled">
                        <?php echo xlt('Enable patient chat panel (Layer 2)'); ?>
                    </label>
                </div>
            </div>
        </div>

        <!-- ==================== AUDIT & DEBUG ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('Audit &amp; Debug'); ?></div>
            <div class="card-body row">
                <div class="col-md-3 form-group">
                    <label for="audit_retention_days"><?php echo xlt('Audit log retention (days)'); ?></label>
                    <input type="number" class="form-control" id="audit_retention_days"
                           name="audit_retention_days" min="7" max="3650"
                           value="<?php echo attr($current['audit_retention_days'] ?? '90'); ?>">
                </div>
                <div class="col-md-6 form-group d-flex align-items-end">
                    <div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="debug_log_content"
                                   name="debug_log_content" value="1"
                                   <?php echo ($current['debug_log_content'] ?? '0') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label text-danger" for="debug_log_content">
                                <strong><?php echo xlt('Debug: log prompts and responses (SENSITIVE — disable in production)'); ?></strong>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== RATE LIMITS (M7) ==================== -->
        <div class="ai-settings-section card">
            <div class="card-header"><?php echo xlt('Rate Limits'); ?></div>
            <div class="card-body row">
                <div class="col-md-4 form-group">
                    <label for="rate_limit_draft_per_min"><?php echo xlt('Draft generation per minute (0 = unlimited)'); ?></label>
                    <input type="number" class="form-control" id="rate_limit_draft_per_min"
                           name="rate_limit_draft_per_min" min="0" max="1000"
                           value="<?php echo attr($current['rate_limit_draft_per_min'] ?? '6'); ?>">
                </div>
                <div class="col-md-4 form-group">
                    <label for="rate_limit_chat_per_min"><?php echo xlt('Chat questions per minute (0 = unlimited)'); ?></label>
                    <input type="number" class="form-control" id="rate_limit_chat_per_min"
                           name="rate_limit_chat_per_min" min="0" max="1000"
                           value="<?php echo attr($current['rate_limit_chat_per_min'] ?? '10'); ?>">
                </div>
                <div class="col-md-4 form-group">
                    <label for="rate_limit_transcribe_per_min"><?php echo xlt('Audio transcriptions per minute (0 = unlimited)'); ?></label>
                    <input type="number" class="form-control" id="rate_limit_transcribe_per_min"
                           name="rate_limit_transcribe_per_min" min="0" max="1000"
                           value="<?php echo attr($current['rate_limit_transcribe_per_min'] ?? '4'); ?>">
                </div>
                <div class="col-12">
                    <small class="form-text text-muted">
                        <?php echo xlt('Per-user limits over a rolling 60-second window. Exceeding a limit returns HTTP 429 (metadata-only audit). Set 0 to disable a limit.'); ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- Save -->
        <div class="mb-4">
            <button type="submit" class="btn btn-primary"><?php echo xlt('Save Settings'); ?></button>
        </div>

    </form>

    <!-- ==================== ADMIN TEST BENCH (WHISPER) ==================== -->
    <div class="ai-settings-section card border-info mb-4">
        <div class="card-header bg-light text-dark font-weight-bold d-flex justify-content-between align-items-center">
            <span><?php echo xlt('Admin Test Bench — Whisper Audio Transcription'); ?></span>
            <span class="badge badge-info"><?php echo xlt('Upload-only (Test mode)'); ?></span>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                <?php echo xlt('Upload an audio file to test end-to-end Whisper transcription through the production validation pipeline, host-shared flock lock, and polling worker. Audited with patient_id = 0, encounter_id = 0 and flagged as test.'); ?>
            </p>
            <div class="row align-items-center mb-3">
                <div class="col-md-6 form-group mb-md-0">
                    <input type="file" class="form-control-file border p-1 rounded w-100" id="test_audio_file"
                           accept="audio/*,.wav,.mp3,.m4a,.ogg,.webm">
                </div>
                <div class="col-md-6">
                    <button type="button" class="btn btn-sm btn-info" id="btn-run-test-transcribe">
                        <?php echo xlt('Transcribe Test Audio'); ?>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info ml-2" id="btn-record-test-transcribe">
                        <?php echo xlt('Record from Microphone'); ?>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary ml-2 d-none" id="btn-cancel-test-transcribe">
                        <?php echo xlt('Cancel'); ?>
                    </button>
                </div>
            </div>

            <div id="test-transcribe-feedback" class="mb-3 d-none">
                <div class="d-flex align-items-center">
                    <div class="spinner-border spinner-border-sm text-info mr-2 d-none" id="test-transcribe-spinner" role="status">
                        <span class="sr-only"><?php echo xlt('Processing...'); ?></span>
                    </div>
                    <span id="test-transcribe-status-text" class="font-weight-bold"></span>
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="test_transcribe_output"><strong><?php echo xlt('Transcript Output:'); ?></strong></label>
                <textarea class="form-control" id="test_transcribe_output" rows="4" readonly
                          placeholder="<?php echo attr(xlt('Transcript will appear here once processing completes...')); ?>"></textarea>
                <small id="test_transcribe_meta" class="form-text text-muted mt-1"></small>
            </div>
        </div>
    </div>

    <!-- ==================== ADMIN TEST BENCH (AI PROVIDER) ==================== -->
    <div class="ai-settings-section card border-primary mb-4">
        <div class="card-header bg-light text-dark font-weight-bold d-flex justify-content-between align-items-center">
            <span><i class="fa fa-robot text-primary mr-2"></i><?php echo xlt('Admin Test Bench — Synthetic AI Prompt Test (M3 Provider Layer)'); ?></span>
            <span class="badge badge-primary"><?php echo xlt('Synthetic prompt (No patient data)'); ?></span>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-3">
                <?php echo xlt('Send a synthetic test prompt through the real provider layer (Gemini, OpenAI, Anthropic, Grok, or Z.ai). Verifies authentication, HTTPS payload formatting, token counting, and audit recording. Audited with patient_id = 0.'); ?>
            </p>
            <div class="row mb-3">
                <div class="col-md-3 form-group">
                    <label for="test_prompt_provider"><strong><?php echo xlt('Provider'); ?></strong></label>
                    <select class="form-control" id="test_prompt_provider">
                        <option value="openai_compatible" <?php echo ($current['active_provider'] ?? 'openai_compatible') === 'openai_compatible' ? 'selected' : ''; ?>>OpenAI-compatible (Ollama / Local)</option>
                        <option value="mock" <?php echo ($current['active_provider'] ?? '') === 'mock' ? 'selected' : ''; ?>>Mock (Offline Testing)</option>
                        <option value="gemini" <?php echo ($current['active_provider'] ?? '') === 'gemini' ? 'selected' : ''; ?>>Google Gemini</option>
                        <option value="openai" <?php echo ($current['active_provider'] ?? '') === 'openai' ? 'selected' : ''; ?>>OpenAI (Cloud)</option>
                        <option value="anthropic" <?php echo ($current['active_provider'] ?? '') === 'anthropic' ? 'selected' : ''; ?>>Anthropic</option>
                        <option value="grok" <?php echo ($current['active_provider'] ?? '') === 'grok' ? 'selected' : ''; ?>>Grok (xAI)</option>
                        <option value="zai" <?php echo ($current['active_provider'] ?? '') === 'zai' ? 'selected' : ''; ?>>Z.ai (GLM)</option>
                    </select>
                </div>
                <div class="col-md-9 form-group">
                    <label for="test_system_prompt"><?php echo xlt('System prompt (optional):'); ?></label>
                    <input type="text" class="form-control" id="test_system_prompt"
                           value="<?php echo attr('You are a concise medical triage assistant. Answer in two brief sentences.'); ?>">
                </div>
                <div class="col-12 form-group">
                    <label for="test_user_prompt"><strong><?php echo xlt('User prompt (synthetic only):'); ?></strong></label>
                    <textarea class="form-control" id="test_user_prompt" rows="2"><?php echo text('Explain the clinical significance of a blood pressure reading of 150/95 mmHg.'); ?></textarea>
                </div>
                <div class="col-12">
                    <button type="button" class="btn btn-primary" id="btn-run-test-prompt">
                        <i class="fa fa-paper-plane mr-1"></i><?php echo xlt('Run Test Prompt'); ?>
                    </button>
                    <span class="spinner-border spinner-border-sm text-primary ml-2 d-none" id="test-prompt-spinner" role="status"></span>
                    <span id="test-prompt-feedback" class="ml-2 font-weight-bold"></span>
                </div>
            </div>

            <div class="form-group mb-0">
                <label for="test_prompt_output"><strong><?php echo xlt('AI Provider Response:'); ?></strong></label>
                <textarea class="form-control font-monospace" id="test_prompt_output" rows="4" readonly
                          placeholder="<?php echo attr(xlt('Provider response will appear here...')); ?>"></textarea>
                <div id="test_prompt_stats" class="mt-2 text-muted small"></div>
            </div>
        </div>
    </div>

    <!-- ==================== ADMIN TEST BENCH (PATIENT CONTEXT PREVIEW & LEAK CHECK) ==================== -->
    <div class="ai-settings-section card border-success mb-4">
        <div class="card-header bg-light text-dark font-weight-bold d-flex justify-content-between align-items-center">
            <span><?php echo xlt('Admin Test Bench — Patient Context Preview & Leak Check'); ?></span>
            <span class="badge badge-success"><?php echo xlt('M4 Privacy Verification'); ?></span>
        </div>
        <div class="card-body">
            <p class="text-muted small">
                <?php echo xlt('Generates the exact anonymized/redacted prompt context that would be sent to the AI model for a selected patient. Runs an automated leak check verifying that the patient\'s real name, surname, DOB, phone, email, and national/SSN identifiers do not appear anywhere in the assembled text. Audited with patient ID but without clinical text.'); ?>
            </p>

            <div class="form-row align-items-end mb-3">
                <div class="col-md-3 form-group mb-0">
                    <label for="preview_patient_id"><strong><?php echo xlt('Patient ID (PID) / External ID:'); ?></strong></label>
                    <input type="text" class="form-control" id="preview_patient_id" placeholder="<?php echo attr(xlt('e.g. 1')); ?>" value="1">
                </div>
                <div class="col-md-5 form-group mb-0">
                    <button type="button" class="btn btn-success" id="btn-preview-context">
                        <i class="fa fa-user-shield mr-1"></i><?php echo xlt('Generate Context & Check Leaks'); ?>
                    </button>
                    <span class="spinner-border spinner-border-sm text-success ml-2 d-none" id="preview-context-spinner" role="status"></span>
                </div>
            </div>

            <!-- Leak Check Result Banner -->
            <div id="leak-check-banner" class="d-none mb-3"></div>

            <div class="form-group mb-0">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="preview_context_output" class="mb-0"><strong><?php echo xlt('Compiled Patient Context:'); ?></strong></label>
                    <span id="preview-context-meta" class="text-muted small"></span>
                </div>
                <textarea class="form-control font-monospace" id="preview_context_output" rows="10" readonly
                          placeholder="<?php echo attr(xlt('Patient context preview will appear here...')); ?>"></textarea>
            </div>
        </div>
    </div>

</div><!-- /container-fluid -->

<script>
(function () {
    // 1. Show/hide provider fieldsets based on active provider selection
    const select = document.getElementById('active_provider');
    function toggle() {
        ['openai_compatible', 'mock', 'openai', 'anthropic', 'gemini', 'grok', 'zai'].forEach(function (p) {
            const el = document.getElementById('fields-' + p);
            if (el) el.style.display = (select.value === p) ? '' : 'none';
        });
    }
    if (select) {
        select.addEventListener('change', toggle);
        toggle();
    }

    const webRoot = <?php echo json_encode($webRoot); ?>;
    const csrfToken = <?php echo json_encode($csrf); ?>;
    const siteId = <?php echo json_encode($siteId ?? 'default'); ?>;
    const publicEndpoint = webRoot + '/interface/modules/custom_modules/oe-module-ai-assistant/public/index.php';

    // 2. Test Whisper Connection
    const btnTestWhisper = document.getElementById('btn-test-whisper');
    const whisperResult = document.getElementById('whisper-test-result');
    if (btnTestWhisper && whisperResult) {
        btnTestWhisper.addEventListener('click', function () {
            const whisperUrl = (document.getElementById('whisper_url') ? document.getElementById('whisper_url').value : '').trim();
            whisperResult.className = 'ml-2 text-muted';
            whisperResult.textContent = '<?php echo xlt('Testing connection...'); ?>';
            btnTestWhisper.disabled = true;

            const formData = new FormData();
            formData.append('csrf_token_form', csrfToken);
            formData.append('whisper_url', whisperUrl);

            fetch(publicEndpoint + '?action=test_whisper&site=' + encodeURIComponent(siteId), {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (res) {
                return res.json().then(function (data) { return { status: res.status, data: data }; });
            })
            .then(function (resObj) {
                btnTestWhisper.disabled = false;
                const data = resObj.data;
                if (data.ok) {
                    whisperResult.className = 'ml-2 text-success font-weight-bold';
                    whisperResult.textContent = '<?php echo xlt('Connection successful'); ?> (' + data.latency_ms + 'ms, HTTP ' + data.status_code + ')';
                } else {
                    whisperResult.className = 'ml-2 text-danger font-weight-bold';
                    whisperResult.textContent = '<?php echo xlt('Connection failed:'); ?> ' + (data.error || ('HTTP ' + resObj.status));
                }
            })
            .catch(function (err) {
                btnTestWhisper.disabled = false;
                whisperResult.className = 'ml-2 text-danger font-weight-bold';
                whisperResult.textContent = '<?php echo xlt('Request error:'); ?> ' + err.message;
            });
        });
    }

    // 3. Admin Test Bench (Upload-only test audio transcription)
    const btnRunTest = document.getElementById('btn-run-test-transcribe');
    const btnCancelTest = document.getElementById('btn-cancel-test-transcribe');
    const fileInput = document.getElementById('test_audio_file');
    const feedbackDiv = document.getElementById('test-transcribe-feedback');
    const spinner = document.getElementById('test-transcribe-spinner');
    const statusText = document.getElementById('test-transcribe-status-text');
    const outputArea = document.getElementById('test_transcribe_output');
    const metaText = document.getElementById('test_transcribe_meta');

    let pollTimer = null;
    let pollStart = 0;
    // Set by the microphone recorder so it can feed the same test bench flow.
    let pendingTestFile = null;

    function stopTestBenchPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        if (spinner) spinner.classList.add('d-none');
        if (btnCancelTest) btnCancelTest.classList.add('d-none');
        if (btnRunTest) btnRunTest.disabled = false;
    }

    if (btnCancelTest) {
        btnCancelTest.addEventListener('click', function () {
            stopTestBenchPolling();
            if (statusText) {
                statusText.className = 'text-warning font-weight-bold';
                statusText.textContent = '<?php echo xlt('Polling cancelled by user.'); ?>';
            }
        });
    }

    if (btnRunTest && fileInput) {
        btnRunTest.addEventListener('click', function () {
            // The microphone recorder pre-loads a blob here before clicking the button.
            const file = pendingTestFile || ((fileInput.files && fileInput.files.length > 0) ? fileInput.files[0] : null);
            pendingTestFile = null;

            if (!file) {
                alert('<?php echo xlt('Please select an audio file first.'); ?>');
                return;
            }

            outputArea.value = '';
            metaText.textContent = '';
            feedbackDiv.classList.remove('d-none');
            spinner.classList.remove('d-none');
            btnCancelTest.classList.remove('d-none');
            statusText.className = 'text-info font-weight-bold';
            statusText.textContent = '<?php echo xlt('Submitting test audio...'); ?>';
            btnRunTest.disabled = true;

            const formData = new FormData();
            formData.append('csrf_token_form', csrfToken);
            formData.append('test_mode', '1');
            formData.append('audio', file);

            fetch(publicEndpoint + '?action=transcribe_submit&site=' + encodeURIComponent(siteId), {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (res) {
                return res.json().then(function (data) { return { status: res.status, data: data }; });
            })
            .then(function (resObj) {
                const status = resObj.status;
                const data = resObj.data;

                if (status === 429) {
                    stopTestBenchPolling();
                    statusText.className = 'text-danger font-weight-bold';
                    statusText.textContent = '<?php echo xlt('Server busy (HTTP 429): transcription lock currently held by another worker.'); ?>';
                    return;
                }

                if (status !== 200 && status !== 202) {
                    stopTestBenchPolling();
                    statusText.className = 'text-danger font-weight-bold';
                    statusText.textContent = '<?php echo xlt('Error:'); ?> ' + (data.error || ('HTTP ' + status));
                    return;
                }

                const jobId = data.job_id;
                if (!jobId) {
                    stopTestBenchPolling();
                    statusText.className = 'text-danger font-weight-bold';
                    statusText.textContent = '<?php echo xlt('Invalid response: missing job_id'); ?>';
                    return;
                }

                // If already completed synchronously
                if (data.status === 'completed' && data.text !== undefined) {
                    stopTestBenchPolling();
                    statusText.className = 'text-success font-weight-bold';
                    statusText.textContent = '<?php echo xlt('Transcription completed!'); ?>';
                    outputArea.value = data.text;
                    metaText.textContent = '<?php echo xlt('Latency:'); ?> ' + (data.duration_ms || 0) + ' ms | Job: ' + jobId;
                    return;
                }

                // Begin Polling
                pollStart = Date.now();
                statusText.className = 'text-info font-weight-bold';
                statusText.textContent = '<?php echo xlt('Processing audio in background...'); ?> (0s)';

                pollTimer = setInterval(function () {
                    const elapsedSec = Math.round((Date.now() - pollStart) / 1000);
                    statusText.textContent = '<?php echo xlt('Processing audio in background...'); ?> (' + elapsedSec + 's)';

                    fetch(publicEndpoint + '?action=transcribe_status&site=' + encodeURIComponent(siteId) + '&job_id=' + encodeURIComponent(jobId), {
                        credentials: 'same-origin'
                    })
                    .then(function (pRes) {
                        return pRes.json().then(function (pData) { return { status: pRes.status, data: pData }; });
                    })
                    .then(function (pResObj) {
                        const pStatus = pResObj.status;
                        const pData = pResObj.data;

                        if (pStatus === 404) {
                            stopTestBenchPolling();
                            statusText.className = 'text-danger font-weight-bold';
                            statusText.textContent = '<?php echo xlt('Job expired or not found.'); ?>';
                            return;
                        }

                        if (pData.status === 'completed') {
                            stopTestBenchPolling();
                            statusText.className = 'text-success font-weight-bold';
                            statusText.textContent = '<?php echo xlt('Transcription completed!'); ?>';
                            outputArea.value = pData.text || '';
                            metaText.textContent = '<?php echo xlt('Duration:'); ?> ' + (pData.duration_ms || 0) + ' ms | Job: ' + jobId;
                        } else if (pData.status === 'error') {
                            stopTestBenchPolling();
                            statusText.className = 'text-danger font-weight-bold';
                            statusText.textContent = '<?php echo xlt('Transcription failed:'); ?> ' + (pData.error_code || '<?php echo xlt('Unknown error occurred'); ?>');
                        }
                    })
                    .catch(function (pollErr) {
                        if (elapsedSec > 180) {
                            stopTestBenchPolling();
                            statusText.className = 'text-danger font-weight-bold';
                            statusText.textContent = '<?php echo xlt('Polling timed out.'); ?>';
                        }
                    });
                }, 1000);
            })
            .catch(function (err) {
                stopTestBenchPolling();
                statusText.className = 'text-danger font-weight-bold';
                statusText.textContent = '<?php echo xlt('Submission error:'); ?> ' + err.message;
            });
        });
    }

    // 3b. Microphone test — live level meter + device selection.
    // The chosen device is stored in localStorage so the dictation toolbar (soap-ai.js)
    // can reuse it in the same browser.
    const MIC_DEVICE_KEY = 'oe_ai_mic_device_id';
    const micDeviceSelect = document.getElementById('mic_device_select');
    const micDeviceHint = document.getElementById('mic-device-hint');
    const micDeviceLabel = document.getElementById('mic-device-label');
    const micTestStatus = document.getElementById('mic-test-status');
    const micLevelBar = document.getElementById('mic-level-bar');
    const btnMicRefresh = document.getElementById('btn-mic-refresh');
    const btnMicStart = document.getElementById('btn-mic-test-start');
    const btnMicStop = document.getElementById('btn-mic-test-stop');

    let micStream = null;
    let micAudioCtx = null;
    let micAnalyser = null;
    let micData = null;
    let micRaf = null;

    function describeMicError(err) {
        if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
            return '<?php echo xlt('Microphone permission denied. Please allow access and try again.'); ?>';
        }
        if (err && (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError')) {
            return '<?php echo xlt('No microphone was found on this device.'); ?>';
        }
        return '<?php echo xlt('Could not access the microphone.'); ?>' + (err && err.message ? ' (' + err.message + ')' : '');
    }

    function getSavedMicDeviceId() {
        if (micDeviceSelect && micDeviceSelect.value) return micDeviceSelect.value;
        try { return localStorage.getItem(MIC_DEVICE_KEY) || ''; } catch (e) { return ''; }
    }

    function refreshMicDevices() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
            return;
        }
        navigator.mediaDevices.enumerateDevices().then(function (devices) {
            const inputs = devices.filter(function (d) { return d.kind === 'audioinput'; });
            const saved = getSavedMicDeviceId();
            micDeviceSelect.innerHTML = '';
            inputs.forEach(function (d, i) {
                const opt = document.createElement('option');
                opt.value = d.deviceId;
                opt.textContent = d.label || ('<?php echo xlt('Microphone'); ?> ' + (i + 1));
                if (d.deviceId === saved) opt.selected = true;
                micDeviceSelect.appendChild(opt);
            });
            if (inputs.length === 0) {
                const opt = document.createElement('option');
                opt.value = '';
                opt.textContent = '<?php echo xlt('No microphone was found on this device.'); ?>';
                micDeviceSelect.appendChild(opt);
            }
        }).catch(function () {
            // enumerateDevices can reject before permission is granted; ignore silently.
        });
    }

    function updateMicLevel() {
        if (!micAnalyser) return;
        micAnalyser.getByteTimeDomainData(micData);
        let sum = 0;
        for (let i = 0; i < micData.length; i++) {
            const v = (micData[i] - 128) / 128;
            sum += v * v;
        }
        const level = Math.min(100, Math.round(Math.sqrt(sum / micData.length) * 300));
        if (micLevelBar) {
            micLevelBar.style.width = level + '%';
            micLevelBar.className = 'progress-bar ' + (level >= 5 ? 'bg-success' : 'bg-secondary');
            micLevelBar.setAttribute('aria-valuenow', String(level));
        }
        if (level >= 5 && micTestStatus) {
            micTestStatus.className = 'ml-2 text-success font-weight-bold';
            micTestStatus.textContent = '<?php echo xlt('Listening, signal detected:'); ?> ' + level + '%';
        }
        micRaf = requestAnimationFrame(updateMicLevel);
    }

    function stopMicTest() {
        if (micRaf) { cancelAnimationFrame(micRaf); micRaf = null; }
        if (micStream) {
            micStream.getTracks().forEach(function (tr) { try { tr.stop(); } catch (e) {} });
            micStream = null;
        }
        if (micAudioCtx) { try { micAudioCtx.close(); } catch (e) {} micAudioCtx = null; }
        micAnalyser = null;
        if (micLevelBar) {
            micLevelBar.style.width = '0%';
            micLevelBar.className = 'progress-bar bg-secondary';
            micLevelBar.setAttribute('aria-valuenow', '0');
        }
        if (btnMicStart) btnMicStart.classList.remove('d-none');
        if (btnMicStop) btnMicStop.classList.add('d-none');
    }

    function startMicTest() {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            micTestStatus.className = 'ml-2 text-danger font-weight-bold';
            micTestStatus.textContent = '<?php echo xlt('Audio capture is not supported in this browser.'); ?>';
            return;
        }
        const deviceId = getSavedMicDeviceId();
        const constraints = deviceId ? { audio: { deviceId: { exact: deviceId } } } : { audio: true };

        micTestStatus.className = 'ml-2 text-info font-weight-bold';
        micTestStatus.textContent = '<?php echo xlt('Requesting microphone access...'); ?>';

        navigator.mediaDevices.getUserMedia(constraints).then(function (stream) {
            micStream = stream;
            // Device labels are only exposed after permission is granted.
            refreshMicDevices();

            const track = stream.getAudioTracks()[0];
            if (micDeviceLabel) {
                micDeviceLabel.textContent = '<?php echo xlt('Active device:'); ?> ' + (track && track.label ? track.label : '');
            }

            micAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const source = micAudioCtx.createMediaStreamSource(stream);
            micAnalyser = micAudioCtx.createAnalyser();
            micAnalyser.fftSize = 2048;
            micData = new Uint8Array(micAnalyser.fftSize);
            source.connect(micAnalyser);

            if (btnMicStart) btnMicStart.classList.add('d-none');
            if (btnMicStop) btnMicStop.classList.remove('d-none');
            micTestStatus.className = 'ml-2 text-info font-weight-bold';
            micTestStatus.textContent = '<?php echo xlt('Listening... speak now.'); ?>';

            micRaf = requestAnimationFrame(updateMicLevel);
        }).catch(function (err) {
            stopMicTest();
            micTestStatus.className = 'ml-2 text-danger font-weight-bold';
            micTestStatus.textContent = describeMicError(err);
        });
    }

    if (micDeviceSelect) {
        micDeviceSelect.addEventListener('change', function () {
            if (!micDeviceSelect.value) return;
            try { localStorage.setItem(MIC_DEVICE_KEY, micDeviceSelect.value); } catch (e) {}
            if (micDeviceHint) {
                micDeviceHint.className = 'form-text text-success';
                micDeviceHint.textContent = '<?php echo xlt('Saved. AI dictation will use this microphone in this browser.'); ?>';
            }
        });
        refreshMicDevices();
    }
    if (btnMicRefresh) {
        btnMicRefresh.addEventListener('click', refreshMicDevices);
    }
    if (btnMicStart) {
        btnMicStart.addEventListener('click', startMicTest);
    }
    if (btnMicStop) {
        btnMicStop.addEventListener('click', function () {
            stopMicTest();
            micTestStatus.className = 'ml-2 text-muted';
            micTestStatus.textContent = '<?php echo xlt('Microphone test stopped.'); ?>';
        });
    }
    window.addEventListener('beforeunload', stopMicTest);

    // 3c. Record from the microphone and hand the blob to the Whisper test bench above.
    const btnRecordTest = document.getElementById('btn-record-test-transcribe');
    let testRecorder = null;
    let testRecordStream = null;
    let testRecordChunks = [];

    function stopTestRecording() {
        if (testRecorder && testRecorder.state !== 'inactive') {
            testRecorder.stop();
        }
        if (btnRecordTest) {
            btnRecordTest.textContent = '<?php echo xlt('Record from Microphone'); ?>';
            btnRecordTest.classList.remove('btn-danger');
            btnRecordTest.classList.add('btn-outline-info');
        }
    }

    if (btnRecordTest) {
        btnRecordTest.addEventListener('click', function () {
            if (testRecorder && testRecorder.state === 'recording') {
                stopTestRecording();
                return;
            }
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                alert('<?php echo xlt('Audio capture is not supported in this browser.'); ?>');
                return;
            }
            const deviceId = getSavedMicDeviceId();
            const constraints = deviceId ? { audio: { deviceId: { exact: deviceId } } } : { audio: true };

            navigator.mediaDevices.getUserMedia(constraints).then(function (stream) {
                testRecordStream = stream;
                testRecordChunks = [];
                let mimeType = '';
                if (window.MediaRecorder) {
                    const candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'];
                    for (let i = 0; i < candidates.length; i++) {
                        if (MediaRecorder.isTypeSupported(candidates[i])) { mimeType = candidates[i]; break; }
                    }
                }
                try {
                    testRecorder = mimeType ? new MediaRecorder(stream, { mimeType: mimeType }) : new MediaRecorder(stream);
                } catch (e) {
                    testRecorder = new MediaRecorder(stream);
                }
                testRecorder.ondataavailable = function (e) {
                    if (e.data && e.data.size > 0) testRecordChunks.push(e.data);
                };
                testRecorder.onstop = function () {
                    if (testRecordStream) {
                        testRecordStream.getTracks().forEach(function (tr) { try { tr.stop(); } catch (e) {} });
                        testRecordStream = null;
                    }
                    if (testRecordChunks.length === 0) return;
                    const type = (testRecorder && testRecorder.mimeType) || 'audio/webm';
                    const blob = new Blob(testRecordChunks, { type: type });
                    const file = new File([blob], 'microphone-test.webm', { type: type });
                    pendingTestFile = file;
                    stopTestBenchPolling();
                    if (btnRunTest) btnRunTest.click();
                };
                testRecorder.start(250);
                btnRecordTest.textContent = '<?php echo xlt('Stop Recording'); ?>';
                btnRecordTest.classList.remove('btn-outline-info');
                btnRecordTest.classList.add('btn-danger');
            }).catch(function (err) {
                alert(describeMicError(err));
            });
        });
    }

    // 4. Provider connection test buttons (Gemini / OpenAI / Anthropic / Grok / Z.ai)
    document.querySelectorAll('.btn-test-provider').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const provider = btn.dataset.provider;
            const resEl = document.querySelector('.provider-test-result[data-provider="' + provider + '"]');
            const keyInput = document.querySelector('input[name="' + provider + '_api_key"]');
            const enteredKey = keyInput ? keyInput.value.trim() : '';

            if (resEl) {
                resEl.className = 'provider-test-result ml-2 text-muted';
                resEl.textContent = '<?php echo xlt('Testing connection...'); ?>';
            }
            btn.disabled = true;

            const formData = new FormData();
            formData.append('csrf_token_form', csrfToken);
            formData.append('provider', provider);
            if (enteredKey !== '') {
                formData.append('api_key', enteredKey);
            }

            fetch(publicEndpoint + '?action=test_provider&site=' + encodeURIComponent(siteId), {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (res) {
                return res.json().then(function (data) { return { status: res.status, data: data }; });
            })
            .then(function (resObj) {
                btn.disabled = false;
                const data = resObj.data;
                if (data.ok) {
                    resEl.className = 'provider-test-result ml-2 text-success font-weight-bold';
                    let msg = '<?php echo xlt('Connection successful'); ?> (' + data.latency_ms + 'ms, HTTP ' + data.status_code + ')';
                    if (data.models && data.models.length > 0) {
                        msg += ' — ' + data.models.length + ' <?php echo xlt('models discovered'); ?>';
                    }
                    resEl.textContent = msg;
                } else {
                    resEl.className = 'provider-test-result ml-2 text-danger font-weight-bold';
                    resEl.textContent = '<?php echo xlt('Connection failed:'); ?> ' + (data.error || ('HTTP ' + resObj.status));
                }
            })
            .catch(function (err) {
                btn.disabled = false;
                if (resEl) {
                    resEl.className = 'provider-test-result ml-2 text-danger font-weight-bold';
                    resEl.textContent = '<?php echo xlt('Request error:'); ?> ' + err.message;
                }
            });
        });
    });

    // 5. Admin Test Bench (Synthetic AI Prompt Test)
    const btnRunPrompt = document.getElementById('btn-run-test-prompt');
    const promptProviderSelect = document.getElementById('test_prompt_provider');
    const userPromptInput = document.getElementById('test_user_prompt');
    const systemPromptInput = document.getElementById('test_system_prompt');
    const promptSpinner = document.getElementById('test-prompt-spinner');
    const promptFeedback = document.getElementById('test-prompt-feedback');
    const promptOutput = document.getElementById('test_prompt_output');
    const promptStats = document.getElementById('test_prompt_stats');

    if (btnRunPrompt && userPromptInput) {
        btnRunPrompt.addEventListener('click', function () {
            const promptText = userPromptInput.value.trim();
            if (promptText === '') {
                alert('<?php echo xlt('Please enter a synthetic test prompt.'); ?>');
                return;
            }

            const provider = promptProviderSelect ? promptProviderSelect.value : 'gemini';
            const systemText = systemPromptInput ? systemPromptInput.value.trim() : '';

            btnRunPrompt.disabled = true;
            if (promptSpinner) promptSpinner.classList.remove('d-none');
            if (promptFeedback) {
                promptFeedback.className = 'ml-2 text-info font-weight-bold';
                promptFeedback.textContent = '<?php echo xlt('Contacting provider...'); ?>';
            }
            if (promptOutput) promptOutput.value = '';
            if (promptStats) promptStats.innerHTML = '';

            const formData = new FormData();
            formData.append('csrf_token_form', csrfToken);
            formData.append('provider', provider);
            formData.append('prompt', promptText);
            formData.append('system_prompt', systemText);

            fetch(publicEndpoint + '?action=admin_test_prompt&site=' + encodeURIComponent(siteId), {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (res) {
                return res.json().then(function (data) { return { status: res.status, data: data }; });
            })
            .then(function (resObj) {
                btnRunPrompt.disabled = false;
                if (promptSpinner) promptSpinner.classList.add('d-none');
                const data = resObj.data;

                if (data.ok) {
                    promptFeedback.className = 'ml-2 text-success font-weight-bold';
                    promptFeedback.textContent = '<?php echo xlt('Response received!'); ?>';
                    promptOutput.value = data.text;
                    promptStats.innerHTML = '<span class="badge badge-success mr-2">' + (data.provider || '').toUpperCase() + ' (' + data.model + ')</span> ' +
                        '<span><strong><?php echo xlt('Tokens:'); ?></strong> ' + data.tokens_in + ' <?php echo xlt('in'); ?> / ' + data.tokens_out + ' <?php echo xlt('out'); ?> (' + data.total_tokens + ' <?php echo xlt('total'); ?>) | ' +
                        '<strong><?php echo xlt('Latency:'); ?></strong> ' + data.duration_ms + ' ms | ' +
                        '<strong class="text-success"><i class="fa fa-check-circle"></i> <?php echo xlt('Logged in audit table'); ?></strong></span>';
                } else {
                    promptFeedback.className = 'ml-2 text-danger font-weight-bold';
                    promptFeedback.textContent = '<?php echo xlt('Error:'); ?> ' + (data.error_type ? '[' + data.error_type + '] ' : '') + data.error;
                    if (data.error_type === 'ProviderSafetyBlockException') {
                        promptStats.innerHTML = '<span class="text-danger font-weight-bold"><i class="fa fa-ban"></i> <?php echo xlt('Blocked by provider safety filter'); ?></span>';
                    }
                }
            })
            .catch(function (err) {
                btnRunPrompt.disabled = false;
                if (promptSpinner) promptSpinner.classList.add('d-none');
                if (promptFeedback) {
                    promptFeedback.className = 'ml-2 text-danger font-weight-bold';
                    promptFeedback.textContent = '<?php echo xlt('Request error:'); ?> ' + err.message;
                }
            });
        });
    }

    // 5. Patient Context Preview & Leak Check
    const btnPreview = document.getElementById('btn-preview-context');
    const inputPid = document.getElementById('preview_patient_id');
    const spinnerPreview = document.getElementById('preview-context-spinner');
    const bannerLeak = document.getElementById('leak-check-banner');
    const outputContext = document.getElementById('preview_context_output');
    const metaContext = document.getElementById('preview-context-meta');

    if (btnPreview && inputPid) {
        btnPreview.addEventListener('click', function () {
            const pubpid = inputPid.value.trim();
            if (pubpid === '') {
                alert('<?php echo xlt('Please enter a valid Patient ID.'); ?>');
                return;
            }

            btnPreview.disabled = true;
            if (spinnerPreview) spinnerPreview.classList.remove('d-none');
            if (bannerLeak) {
                bannerLeak.className = 'd-none';
                bannerLeak.innerHTML = '';
            }
            if (outputContext) outputContext.value = '';
            if (metaContext) metaContext.textContent = '';

            const formData = new FormData();
            formData.append('csrf_token_form', csrfToken);
            formData.append('pubpid', pubpid);

            fetch(publicEndpoint + '?action=preview_context&site=' + encodeURIComponent(siteId), {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(function (res) {
                return res.json().then(function (data) { return { status: res.status, data: data }; });
            })
            .then(function (resObj) {
                btnPreview.disabled = false;
                if (spinnerPreview) spinnerPreview.classList.add('d-none');
                const data = resObj.data;

                if (data.ok) {
                    if (outputContext) outputContext.value = data.context;
                    if (metaContext) {
                        metaContext.innerHTML = '<strong>' + data.estimated_tokens + '</strong> tokens est. (~4 chars/token) | ' +
                            '<strong>' + data.duration_ms + ' ms</strong> | ' +
                            '<span class="text-success"><i class="fa fa-shield-alt"></i> <?php echo xlt('Audited (no clinical text logged)'); ?></span>';
                    }

                    if (bannerLeak) {
                        bannerLeak.classList.remove('d-none');
                        if (data.leak_check && data.leak_check.pass) {
                            bannerLeak.className = 'alert alert-success d-flex align-items-center mb-3';
                            bannerLeak.innerHTML = '<i class="fa fa-check-circle fa-2x mr-3"></i>' +
                                '<div><strong><?php echo xlt('PASS: No PII Leaks Detected'); ?></strong><br>' +
                                '<small class="text-muted"><?php echo xlt('Patient name, DOB, phone, email, and ID numbers were searched in the output text and none were found.'); ?></small></div>';
                        } else {
                            const leaks = (data.leak_check && data.leak_check.leaks) ? data.leak_check.leaks.join(', ') : '<?php echo xlt('Unknown'); ?>';
                            bannerLeak.className = 'alert alert-danger d-flex align-items-center mb-3';
                            bannerLeak.innerHTML = '<i class="fa fa-exclamation-triangle fa-2x mr-3"></i>' +
                                '<div><strong><?php echo xlt('FAIL: Potential PII Leak Detected!'); ?></strong><br>' +
                                '<small><?php echo xlt('Leaked fields:'); ?> ' + leaks + '</small></div>';
                        }
                    }
                } else {
                    if (bannerLeak) {
                        bannerLeak.classList.remove('d-none');
                        bannerLeak.className = 'alert alert-danger mb-3';
                        bannerLeak.innerHTML = '<strong><?php echo xlt('Error:'); ?></strong> ' + (data.error || '<?php echo xlt('Unknown error occurred'); ?>');
                    }
                }
            })
            .catch(function (err) {
                btnPreview.disabled = false;
                if (spinnerPreview) spinnerPreview.classList.add('d-none');
                if (bannerLeak) {
                    bannerLeak.classList.remove('d-none');
                    bannerLeak.className = 'alert alert-danger mb-3';
                    bannerLeak.innerHTML = '<strong><?php echo xlt('Request error:'); ?></strong> ' + err.message;
                }
            });
        });
    }
}());
</script>
</body>
</html>
