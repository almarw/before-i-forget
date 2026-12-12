<?php
/**
 * Shared add/edit memory form.
 * Needs: $memory (array of values), $mode ('add' | 'edit'), $error (string)
 */
$isEdit   = $mode === 'edit';
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$hasCapsule = !empty($memory['unlock_date']);
?>

<?php if (!empty($error)): ?>
    <div class="alert alert-error reveal"><?php echo e($error); ?></div>
<?php endif; ?>

<form id="memoryForm" class="memory-form" method="POST" enctype="multipart/form-data" novalidate>
    <?php echo csrf_field(); ?>

    <div class="form-grid">

        <!-- LEFT: the story -->
        <div class="form-main card reveal">

            <div class="field">
                <label for="title">Give it a title <span class="req">*</span></label>
                <input type="text" id="title" name="title" maxlength="200" required
                       class="input-title"
                       placeholder="The day we got lost in the old city…"
                       value="<?php echo e($memory['title']); ?>">
            </div>

            <div class="field">
                <div class="label-row">
                    <label for="description">Tell the story</label>
                    <button type="button" class="inspire-btn" data-inspire="#description">
                        <?php echo icon('sparkles', 15); ?> Inspire me
                    </button>
                </div>
                <textarea id="description" name="description" rows="9" maxlength="10000"
                          data-count="#descCount"
                          placeholder="What happened? Who was there? What did it smell, sound and feel like?"><?php
                    echo e($memory['description']);
                ?></textarea>
                <div class="field-hint" id="descCount"></div>
            </div>

            <div class="field">
                <label for="memory_date">When did it happen? <span class="req">*</span></label>
                <input type="date" id="memory_date" name="memory_date" required
                       max="<?php echo today(); ?>"
                       value="<?php echo e($memory['memory_date']); ?>">
            </div>

            <div class="field">
                <label>How did it feel? <span class="req">*</span></label>
                <div class="mood-picker">
                    <?php foreach (MOODS as $name => $m): ?>
                        <label class="mood-option <?php echo $m['class']; ?>">
                            <input type="radio" name="mood" value="<?php echo e($name); ?>" required
                                <?php echo $memory['mood'] === $name ? 'checked' : ''; ?>>
                            <span class="mood-emoji"><?php echo $m['emoji']; ?></span>
                            <span class="mood-name"><?php echo e($name); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT: media + capsule -->
        <div class="form-side">

            <!-- Photo -->
            <section class="media-panel card reveal">
                <h3 class="panel-title"><?php echo icon('image', 18); ?> Photo <small>JPG, PNG, WEBP · 5 MB</small></h3>

                <?php if ($isEdit && !empty($memory['image_path'])): ?>
                    <div class="current-media">
                        <img src="<?php echo e($memory['image_path']); ?>" alt="Current photo">
                        <label class="remove-check"><input type="checkbox" name="remove_image" value="1"> Remove this photo</label>
                    </div>
                <?php endif; ?>

                <label class="dropzone">
                    <input type="file" name="memory_image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="image">
                    <span><?php echo icon('image', 22); ?> <?php echo $isEdit && !empty($memory['image_path']) ? 'Replace photo' : 'Choose a photo'; ?></span>
                </label>
                <div class="preview" data-preview-slot></div>
            </section>

            <!-- Audio -->
            <section class="media-panel card reveal">
                <h3 class="panel-title"><?php echo icon('mic', 18); ?> Voice &amp; sound <small>10 MB</small></h3>

                <?php if ($isEdit && !empty($memory['audio_path'])): ?>
                    <div class="current-media">
                        <audio controls preload="none" src="<?php echo e($memory['audio_path']); ?>"></audio>
                        <label class="remove-check"><input type="checkbox" name="remove_audio" value="1"> Remove this audio</label>
                    </div>
                <?php endif; ?>

                <div class="recorder" data-recorder>
                    <button type="button" class="btn btn-soft" id="recordButton"><?php echo icon('mic', 16); ?> Record</button>
                    <button type="button" class="btn btn-danger-soft" id="stopButton" disabled><?php echo icon('stop', 16); ?> Stop</button>
                    <span class="rec-timer" id="recordTimer">00:00</span>
                </div>
                <p class="field-hint" id="recordStatus">Record your voice right here, or upload a file below.</p>
                <audio id="recordedAudioPreview" controls hidden></audio>
                <button type="button" class="link-btn" id="discardRecording" hidden><?php echo icon('x', 14); ?> Discard recording</button>
                <input type="file" name="memory_audio_record" id="audioRecordInput" hidden>

                <div class="or-divider"><span>or</span></div>

                <label class="dropzone">
                    <input type="file" name="memory_audio_upload" id="audioUpload" accept="audio/*" data-preview="audio">
                    <span><?php echo icon('download', 20); ?> Upload an audio file</span>
                </label>
                <div class="preview" data-preview-slot></div>
            </section>

            <!-- Video -->
            <section class="media-panel card reveal">
                <h3 class="panel-title"><?php echo icon('video', 18); ?> Video <small>MP4, WEBM, MOV · 50 MB</small></h3>

                <?php if ($isEdit && !empty($memory['video_path'])): ?>
                    <div class="current-media">
                        <video controls preload="metadata" src="<?php echo e($memory['video_path']); ?>"></video>
                        <label class="remove-check"><input type="checkbox" name="remove_video" value="1"> Remove this video</label>
                    </div>
                <?php endif; ?>

                <label class="dropzone">
                    <input type="file" name="memory_video" accept="video/mp4,video/webm,video/quicktime,video/ogg" data-preview="video">
                    <span><?php echo icon('video', 20); ?> <?php echo $isEdit && !empty($memory['video_path']) ? 'Replace video' : 'Choose a video'; ?></span>
                </label>
                <div class="preview" data-preview-slot></div>
            </section>

            <!-- Time capsule -->
            <section class="media-panel capsule-panel card reveal">
                <label class="switch">
                    <input type="checkbox" id="capsuleToggle" <?php echo $hasCapsule ? 'checked' : ''; ?>>
                    <span class="slider"></span>
                    <span class="switch-label"><?php echo icon('lock', 17); ?> Make it a time capsule</span>
                </label>
                <p class="field-hint">
                    Seal this memory like a letter to your future self.
                    It stays locked — with a live countdown — until the day you choose.
                </p>
                <div id="capsuleDate" class="field" <?php echo $hasCapsule ? '' : 'hidden'; ?>>
                    <label for="unlock_date">Open on</label>
                    <input type="date" id="unlock_date" name="unlock_date" min="<?php echo $tomorrow; ?>"
                           value="<?php echo e($memory['unlock_date'] ?? ''); ?>">
                </div>
            </section>
        </div>
    </div>

    <div class="form-actions">
        <a href="<?php echo $isEdit ? 'memory.php?id=' . (int)$memory['id'] : 'dashboard.php'; ?>" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg" id="saveButton">
            <?php echo $isEdit ? 'Save changes' : 'Save my memory ♡'; ?>
        </button>
    </div>
</form>
