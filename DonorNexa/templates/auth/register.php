<div class="auth-wrapper">
    <div class="auth-card register-card">
        <div class="auth-header">
            <span class="auth-logo"><i class="fa-solid fa-droplet text-crimson"></i> Donor<strong>Nexa</strong></span>
            <h2>Create an Account</h2>
            <p>Join the national smart blood coordination network</p>
        </div>

        <!-- Registration Tabs -->
        <div class="register-tabs" role="tablist">
            <button type="button" class="tab-btn <?= empty($activeTab) || $activeTab === 'donor' ? 'active' : '' ?>" onclick="switchRegisterTab('donor', this)">
                <i class="fa-solid fa-heart-pulse"></i> Voluntary Donor
            </button>
            <button type="button" class="tab-btn <?= ($activeTab ?? '') === 'hospital' ? 'active' : '' ?>" onclick="switchRegisterTab('hospital', this)">
                <i class="fa-solid fa-hospital"></i> Hospital / Blood Bank
            </button>
        </div>

        <!-- Donor Registration Form -->
        <div id="donorTabContent" class="tab-pane <?= empty($activeTab) || $activeTab === 'donor' ? 'active' : '' ?>">
            <form action="<?= url('register.php') ?>" method="POST" class="auth-form" id="donorRegForm">
                <input type="hidden" name="register_as" value="donor">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-row">
                    <div class="form-group col">
                        <label for="donor_name"><i class="fa-solid fa-user"></i> Full Name *</label>
                        <input type="text" id="donor_name" name="name" class="form-control" placeholder="e.g. Muhammad Usman" value="<?= e($old['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group col">
                        <label for="donor_email"><i class="fa-solid fa-envelope"></i> Email Address *</label>
                        <input type="email" id="donor_email" name="email" class="form-control" placeholder="name@domain.com" value="<?= e($old['email'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="donor_bg"><i class="fa-solid fa-droplet text-crimson"></i> Blood Group *</label>
                        <select id="donor_bg" name="blood_group" class="form-control" required>
                            <option value="">Select Blood Group</option>
                            <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg): ?>
                                <option value="<?= $bg ?>" <?= ($old['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col">
                        <label for="donor_city"><i class="fa-solid fa-location-dot"></i> City *</label>
                        <select id="donor_city" name="city_id" class="form-control" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= ((int)($old['city_id'] ?? 0)) === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['city_name']) ?> (<?= e($c['province']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="donor_dob"><i class="fa-solid fa-cake-candles"></i> Date of Birth * (Age 18–60)</label>
                        <input type="date" id="donor_dob" name="dob" class="form-control" value="<?= e($old['dob'] ?? '') ?>" required>
                    </div>
                    <div class="form-group col">
                        <label for="donor_weight"><i class="fa-solid fa-weight-scale"></i> Weight (kg) * (Min 50 kg)</label>
                        <input type="number" step="0.5" min="45" max="150" id="donor_weight" name="weight" class="form-control" placeholder="e.g. 68" value="<?= e($old['weight'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="donor_phone"><i class="fa-solid fa-phone"></i> Mobile Number *</label>
                        <input type="text" id="donor_phone" name="phone" class="form-control" placeholder="0300-1234567" value="<?= e($old['phone'] ?? '') ?>" required>
                        <small class="form-text text-muted">Format: 03XX-XXXXXXX (Masked until you accept a request)</small>
                    </div>
                    <div class="form-group col">
                        <label for="donor_cnic"><i class="fa-solid fa-id-card"></i> CNIC Number *</label>
                        <input type="text" id="donor_cnic" name="cnic" class="form-control" placeholder="42101-1234567-1" value="<?= e($old['cnic'] ?? '') ?>" required>
                        <small class="form-text text-muted">Format: #####-#######-#</small>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="donor_pwd"><i class="fa-solid fa-lock"></i> Password *</label>
                        <input type="password" id="donor_pwd" name="password" class="form-control" placeholder="Min 6 characters" required>
                    </div>
                    <div class="form-group col">
                        <label for="donor_pwd_conf"><i class="fa-solid fa-lock"></i> Confirm Password *</label>
                        <input type="password" id="donor_pwd_conf" name="password_confirm" class="form-control" placeholder="Repeat password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg mt-3">
                    <i class="fa-solid fa-user-plus"></i> Register as Voluntary Donor
                </button>
            </form>
        </div>

        <!-- Hospital Registration Form -->
        <div id="hospitalTabContent" class="tab-pane <?= ($activeTab ?? '') === 'hospital' ? 'active' : '' ?>">
            <form action="<?= url('register.php') ?>" method="POST" enctype="multipart/form-data" class="auth-form" id="hospitalRegForm">
                <input type="hidden" name="register_as" value="hospital">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="form-row">
                    <div class="form-group col">
                        <label for="hosp_name"><i class="fa-solid fa-hospital"></i> Hospital / Institute Name *</label>
                        <input type="text" id="hosp_name" name="hospital_name" class="form-control" placeholder="e.g. Aga Khan University Hospital" value="<?= e($old['hospital_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group col">
                        <label for="contact_person"><i class="fa-solid fa-user-tie"></i> Contact Officer Name *</label>
                        <input type="text" id="contact_person" name="name" class="form-control" placeholder="e.g. Dr. Asif Ali" value="<?= e($old['name'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="hosp_email"><i class="fa-solid fa-envelope"></i> Official Hospital Email *</label>
                        <input type="email" id="hosp_email" name="email" class="form-control" placeholder="bloodbank@hospital.edu.pk" value="<?= e($old['email'] ?? '') ?>" required>
                    </div>
                    <div class="form-group col">
                        <label for="hosp_phone"><i class="fa-solid fa-phone"></i> Landline / Emergency Hotline *</label>
                        <input type="text" id="hosp_phone" name="phone" class="form-control" placeholder="021-34930051" value="<?= e($old['phone'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="licence_no"><i class="fa-solid fa-certificate"></i> Healthcare Commission Licence No. *</label>
                        <input type="text" id="licence_no" name="licence_no" class="form-control" placeholder="e.g. SHC-LIC-2024-9988" value="<?= e($old['licence_no'] ?? '') ?>" required>
                    </div>
                    <div class="form-group col">
                        <label for="hosp_city"><i class="fa-solid fa-location-dot"></i> City *</label>
                        <select id="hosp_city" name="city_id" class="form-control" required>
                            <option value="">Select City</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= ((int)($old['city_id'] ?? 0)) === (int)$c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['city_name']) ?> (<?= e($c['province']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="hosp_address"><i class="fa-solid fa-map-location-dot"></i> Complete Physical Address *</label>
                    <textarea id="hosp_address" name="address" class="form-control" rows="2" placeholder="Street, Sector, Ward, City..." required><?= e($old['address'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="licence_file"><i class="fa-solid fa-file-pdf text-danger"></i> Upload Healthcare Commission Licence (PDF only, max 5MB) *</label>
                    <input type="file" id="licence_file" name="licence_file" class="form-control file-input" accept="application/pdf" required>
                    <small class="form-text text-muted">Accounts remain in <em>Pending</em> status until verified by the DonorNexa administration team.</small>
                </div>

                <div class="form-row">
                    <div class="form-group col">
                        <label for="hosp_pwd"><i class="fa-solid fa-lock"></i> Account Password *</label>
                        <input type="password" id="hosp_pwd" name="password" class="form-control" placeholder="Min 6 characters" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg mt-3">
                    <i class="fa-solid fa-hospital-user"></i> Submit Hospital Registration
                </button>
            </form>
        </div>

        <div class="auth-footer">
            Already registered? <a href="<?= url('login.php') ?>">Sign In here</a>
        </div>
    </div>
</div>
