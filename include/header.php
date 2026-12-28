<header class="header">
      <div class="d-flex align-items-center">
        <button id="sidebar-toggler" class="btn btn-icon btn-light me-3">
          <i data-lucide="menu"></i>
        </button>
      </div>
    
      <div class="d-flex align-items-center gap-3">
        <button id="theme-switcher" class="btn btn-icon btn-light rounded-circle" title="Toggle theme">
          <i data-lucide="moon" class="fs-20 theme-icon-moon"></i>
          <i data-lucide="sun" class="fs-20 theme-icon-sun"></i>
        </button>    
        <?php
        $headerProfileImg = basename((string) ($_SESSION['profile_img'] ?? ''));
        $headerAvatarUrl = $headerProfileImg !== ''
            ? $base_url . 'upload/employee/' . rawurlencode($headerProfileImg)
            : $base_url . 'assets/images/user-8.jpg';
        $headerUserName = (string) ($_SESSION['name'] ?? '');
        $headerUserEmail = (string) ($_SESSION['email'] ?? '');
        ?>
        <div class="dropdown dropup">
          <button class="btn btn-light rounded-circle p-0 avatar avatar-md" data-bs-toggle="dropdown">
            <img src="<?php echo htmlspecialchars($headerAvatarUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="User" class="rounded-circle w-100 h-100" style="object-fit: cover;">
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg border mb-2 pb-0 pt-2 rounded-3" style="min-width: 220px;">
            <?php if ($headerUserName !== ''): ?>
            <li class="px-3 pb-2">
              <div class="fw-semibold text-truncate"><?php echo htmlspecialchars($headerUserName, ENT_QUOTES, 'UTF-8'); ?></div>
              <small class="text-muted d-block text-truncate"><?php echo htmlspecialchars($headerUserEmail, ENT_QUOTES, 'UTF-8'); ?></small>
            </li>
            <li>
              <hr class="dropdown-divider">
            </li>
            <?php endif; ?>
            <li><a class='dropdown-item' href='<?php echo $base_url; ?>profile/'><i data-lucide="user" class="me-2 fs-16"></i> Edit Profile</a></li>
            <li><a class='dropdown-item' href='<?php echo $base_url; ?>profile/#changePassword'><i data-lucide="key-round" class="me-2 fs-16"></i> Change Password</a></li>
            <li>
              <hr class="dropdown-divider">
            </li>
            <li><a class="dropdown-item text-danger" href="<?php echo $base_url; ?>logout.php"><i data-lucide="log-out" class="me-2 fs-16"></i> Logout</a>
            </li>
          </ul>
        </div>
      </div>
    </header>