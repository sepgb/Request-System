<?php
$adminName = $adminName ?? ($_SESSION['admin_name'] ?? 'Admin');
$adminPhoto = $adminPhoto ?? ($_SESSION['admin_photo'] ?? null);
$adminInitial = $adminInitial ?? strtoupper(substr($adminName, 0, 1));
?>
<div class="modal-overlay" id="editProfileOverlay" hidden>
    <div class="edit-profile-box" role="dialog" aria-modal="true" aria-labelledby="editProfileTitle">
        <div class="edit-profile-header">
            <span class="edit-profile-header-icon">
                <svg viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="8" r="3.4" stroke="currentColor" stroke-width="1.6" />
                    <path d="M5 20c0-3.6 3.1-6.2 7-6.2s7 2.6 7 6.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                </svg>
            </span>
            <div class="edit-profile-header-text">
                <h3 id="editProfileTitle">Edit Profile</h3>
                <p>Update your account information</p>
            </div>
            <button type="button" class="edit-profile-close" id="editProfileClose" aria-label="Close">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M6 6L18 18M18 6L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                </svg>
            </button>
        </div>

        <form id="editProfileForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="edit-profile-body">

                <div id="editProfileAlert"></div>

                <div class="edit-profile-avatar-row">
                    <span class="edit-profile-avatar" id="editProfileAvatar"><?php echo avatarContent($adminPhoto, $adminInitial, '../'); ?></span>
                    <div>
                        <span class="edit-profile-avatar-name" id="editProfileAvatarName"><?php echo htmlspecialchars($adminName); ?></span>
                        <span class="edit-profile-avatar-role"><?php echo isFullAdmin() ? 'Full Admin' : 'Document Admin'; ?></span> <button type="button" class="edit-profile-photo-btn" id="editProfilePhotoBtn">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M12 16V4M12 4L7 9M12 4L17 9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                <path d="M4 16V18.5A1.5 1.5 0 0 0 5.5 20H18.5A1.5 1.5 0 0 0 20 18.5V16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                            </svg>
                            Change Photo
                        </button>
                        <input type="file" id="editProfilePhotoInput" name="photo" accept="image/png, image/jpeg, image/webp" hidden>
                    </div>
                </div>

                <div class="edit-profile-section">
                    <div class="edit-profile-section-label">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="3" y="5" width="18" height="14" rx="2.5" stroke="currentColor" stroke-width="1.5" />
                            <path d="M3 8H21" stroke="currentColor" stroke-width="1.5" />
                        </svg>
                        Account Information
                    </div>

                    <div class="edit-profile-field">
                        <label for="edit_full_name">Full Name</label>
                        <input type="text" id="edit_full_name" name="full_name" value="<?php echo htmlspecialchars($adminName); ?>" required>
                    </div>

                    <div class="edit-profile-field">
                        <label for="edit_username">Username</label>
                        <input type="text" id="edit_username" name="username" value="<?php echo htmlspecialchars($_SESSION['admin_username'] ?? ''); ?>" required>
                        <p class="edit-profile-hint">Your login username. Must be unique across the system.</p>
                    </div>
                </div>

                <div class="edit-profile-section">
                    <div class="edit-profile-section-label">
                        <svg viewBox="0 0 24 24" fill="none">
                            <rect x="5" y="10.5" width="14" height="9.5" rx="2" stroke="currentColor" stroke-width="1.5" />
                            <path d="M8 10.5V7.5A4 4 0 0 1 16 7.5V10.5" stroke="currentColor" stroke-width="1.5" />
                        </svg>
                        Change Password
                    </div>

                    <div class="edit-profile-field">
                        <label for="edit_current_password">Current Password</label>
                        <input type="password" id="edit_current_password" name="current_password" autocomplete="off">
                    </div>

                    <div class="edit-profile-field">
                        <label for="edit_new_password">New Password</label>
                        <input type="password" id="edit_new_password" name="new_password" autocomplete="new-password" minlength="8">
                    </div>

                    <div class="edit-profile-field">
                        <label for="edit_confirm_password">Confirm New Password</label>
                        <input type="password" id="edit_confirm_password" name="confirm_password" autocomplete="new-password" minlength="8">
                        <p class="edit-profile-hint">Leave the password fields blank if you don't want to change your password.</p>
                    </div>
                </div>

            </div>

            <div class="edit-profile-footer">
                <button type="button" class="btn-modal btn-modal-cancel" id="editProfileCancel">Cancel</button>
                <button type="submit" class="btn-modal btn-modal-save" id="editProfileSave">Save Changes</button>
            </div>
        </form>
    </div>
</div>