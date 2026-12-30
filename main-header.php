<style type="text/css">
  .sekolah{
    float: left;
    background-color: transparent;
    background-image: none;
    padding: 15px 15px;
    font-family: fontAwesome;
    color:#fff;
  }

  .sekolah:hover{
    color:#fff;
  }
</style>
        <!-- Logo -->
        <a href="index.php" class="logo">
          <!-- mini logo for sidebar mini 50x50 pixels -->
          <span class="logo-mini"></span>
          <!-- logo for regular state and mobile devices -->
          <span class="logo-lg"><b>SISFO AKADEMIK</b></span>
        </a>
        <!-- Header Navbar: style can be found in header.less -->
        <nav class="navbar navbar-static-top" role="navigation">
          <!-- Sidebar toggle button-->
          <a href="#" class="sidebar-toggle" data-toggle="offcanvas" role="button">
            <span class="sr-only">Toggle navigation</span>
          </a>

          <?php
          // Notifikasi Bel Refleksi Teman Sejawat (khusus guru dengan id_jenis_ptk = '2')
          if (isset($_SESSION['level']) && $_SESSION['level'] == 'guru' && !empty($_SESSION['id'])) {
            $nip_notif_esc = mysql_real_escape_string($_SESSION['id']);
            $q_chk_ptk2_hdr = mysql_query("SELECT nip FROM rb_guru WHERE nip = '$nip_notif_esc' AND id_jenis_ptk = '2' LIMIT 1");
            if ($q_chk_ptk2_hdr && mysql_num_rows($q_chk_ptk2_hdr) > 0) {
              $jml_notif_refleksi = 0;
              $q_cnt_ref = mysql_query("SELECT COUNT(*) as jml FROM rb_refleksi_teman_sejawat WHERE nip_dinilai = '$nip_notif_esc' AND is_read = 0");
              if ($q_cnt_ref) {
                $r_cnt_ref = mysql_fetch_assoc($q_cnt_ref);
                $jml_notif_refleksi = intval($r_cnt_ref['jml']);
              }
              $q_list_ref = mysql_query("SELECT r.*, g.nama_guru AS nama_penilai, g.foto AS foto_penilai
                                         FROM rb_refleksi_teman_sejawat r
                                         LEFT JOIN rb_guru g ON r.nip_penilai = g.nip
                                         WHERE r.nip_dinilai = '$nip_notif_esc'
                                         ORDER BY r.created_at DESC, r.id_refleksi DESC
                                         LIMIT 5");
          ?>
          <div class="navbar-custom-menu" style="float:left;">
            <ul class="nav navbar-nav">
              <li class="dropdown notifications-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown" title="Notifikasi Refleksi Teman Sejawat">
                  <i class="fa fa-bell-o"></i>
                  <?php if ($jml_notif_refleksi > 0) { ?>
                    <span class="label label-danger"><?php echo $jml_notif_refleksi; ?></span>
                  <?php } ?>
                </a>
                <ul class="dropdown-menu" style="left:0; right:auto; width:320px;">
                  <li class="header">
                    <?php if ($jml_notif_refleksi > 0) { ?>
                      Anda memiliki <strong><?php echo $jml_notif_refleksi; ?></strong> refleksi baru
                    <?php } else { ?>
                      Tidak ada notifikasi refleksi baru
                    <?php } ?>
                  </li>
                  <li>
                    <ul class="menu" style="max-height:320px;">
                      <?php if ($q_list_ref && mysql_num_rows($q_list_ref) > 0) {
                        while ($nr = mysql_fetch_assoc($q_list_ref)) {
                          $nama_p = !empty($nr['nama_penilai']) ? $nr['nama_penilai'] : $nr['nip_penilai'];
                          $foto_p = (isset($nr['foto_penilai']) && trim($nr['foto_penilai']) != '')
                            ? 'foto_pegawai/' . $nr['foto_penilai']
                            : 'foto_siswa/no-image.jpg';
                          $is_new = (intval($nr['is_read']) === 0);
                          $bg_item = $is_new ? 'background:#eef6ff;' : '';
                          $snip = trim(preg_replace('/\s+/', ' ', strip_tags($nr['catatan'])));
                          if (strlen($snip) > 65) $snip = substr($snip, 0, 65) . '...';
                      ?>
                      <li style="<?php echo $bg_item; ?> border-bottom:1px solid #f0f0f0;">
                        <a href="index.php?view=refleksi_teman_sejawat&tab=diterima" style="display:flex; align-items:flex-start; gap:10px; white-space:normal; padding:10px 12px;">
                          <img src="<?php echo htmlspecialchars($foto_p); ?>" alt="Foto" style="width:36px; height:36px; border-radius:50%; object-fit:cover; flex-shrink:0; border:1px solid #ddd;">
                          <div style="flex:1; min-width:0;">
                            <div style="font-size:13px; color:#333; <?php echo $is_new ? 'font-weight:700;' : 'font-weight:600;'; ?> line-height:1.25;">
                              <?php echo htmlspecialchars($nama_p); ?>
                              <?php if ($is_new) { ?><span class="label label-danger pull-right" style="font-size:9px;">Baru</span><?php } ?>
                            </div>
                            <div style="font-size:11px; color:#666; margin-top:3px; line-height:1.3;">
                              <?php echo htmlspecialchars($snip); ?>
                            </div>
                            <div style="font-size:10px; color:#999; margin-top:2px;">
                              <?php echo htmlspecialchars($nr['nilai_penilaian']); ?> &bull; <?php echo htmlspecialchars($nr['tanggal']); ?>
                            </div>
                          </div>
                        </a>
                      </li>
                      <?php }
                      } else { ?>
                      <li>
                        <a href="index.php?view=refleksi_teman_sejawat&tab=diterima" style="color:#777;">
                          <i class="fa fa-info-circle text-muted"></i> Belum ada refleksi masuk.
                        </a>
                      </li>
                      <?php } ?>
                    </ul>
                  </li>
                  <li class="footer"><a href="index.php?view=refleksi_teman_sejawat&tab=diterima">Lihat Semua Refleksi Masuk</a></li>
                </ul>
              </li>
            </ul>
          </div>
          <?php
            }
          }
          ?>

          <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
              <!-- User Account: style can be found in dropdown.less -->
              <li class="dropdown user user-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                  <img src="<?php echo $foto; ?>" class="user-image" alt="User Image">
                  <span class="hidden-xs"><?php echo $nama; ?></span> <span class='caret'></span>
                </a>
                <ul class="dropdown-menu">
                  <!-- User image -->
                  <li class="user-header">
                    <img src="<?php echo $foto; ?>" class="img-circle" alt="User Image">
                    <p>
                      <?php echo $nama; ?>
                      <small><?php echo $level; ?></small>
                    </p>
                  </li>
                  <!-- Menu Body --
                  <li class="user-body">
                    <div class="col-xs-4 text-center">
                      <a href="#">Followers</a>
                    </div>
                    <div class="col-xs-4 text-center">
                      <a href="#">Sales</a>
                    </div>
                    <div class="col-xs-4 text-center">
                      <a href="#">Friends</a>
                    </div>
                  </li>
                  -- Menu Footer-->
                  <li class="user-footer">
                    <div class="pull-left">
                      <a href="index.php" class="btn btn-default btn-flat">Dashboard</a>
                    </div>
                    <div class="pull-right">
                      <?php 
                        if ($_SESSION['level']=='superuser'){
                            echo "<a href='index.php?view=admin&act=edit&id=" . $_SESSION['id'] . "' class='btn btn-default btn-flat'>Edit Profile</a>";
                        }elseif($_SESSION['level']=='kepala'){
                            echo "<a href='index.php?view=admin&act=edit&id=" . $_SESSION['id'] . "' class='btn btn-default btn-flat'>Edit Profile</a>";    
                        }elseif($_SESSION['level']=='guru'){
                            echo "<a href='index.php?view=guru&act=detailguru&id=" . $_SESSION['id'] . "' class='btn btn-default btn-flat' style='display:none;'>View Profile</a>";
                        }elseif($_SESSION['level']=='siswa'){
                            echo "<a href='index.php?view=siswa&act=detailsiswa&id=" . $_SESSION['id_siswa'] . "' class='btn btn-default btn-flat'>View Profile</a>";
                        }
                      ?>
                    </div>
                  </li>
                </ul>
              </li>
              <li><a href="logout.php" onclick="return confirmLogoutApp(event, this.href);">Logout</a></li>

              <script>
              function confirmLogoutApp(e, href) {
                if (e) e.preventDefault();
                var logoutUrl = href || 'logout.php';
                if (typeof Swal !== 'undefined') {
                  Swal.fire({
                    title: 'Konfirmasi Keluar',
                    text: 'Apakah kamu yakin ingin keluar dari sistem?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: '<i class="fa fa-power-off"></i> Ya, Keluar',
                    cancelButtonText: 'Batal',
                    reverseButtons: true
                  }).then(function(result) {
                    if (result.isConfirmed) {
                      window.location.href = logoutUrl;
                    }
                  });
                  return false;
                }
                return confirm('Apakah kamu yakin ingin keluar dari sistem?');
              }
              </script>

                            <!-- Messages: style can be found in dropdown.less--
              <li class="dropdown messages-menu">
                <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                  <i class="fa fa-envelope-o"></i> Pesan Masuk
                  <span class="label label-success">4</span>
                </a>
                <ul class="dropdown-menu">
                  <li class="header">You have 4 messages</li>
                  <li>
                    <!-- inner menu: contains the actual data --
                    <ul class="menu">
                      <li><!-- start message -
                        <a href="#">
                          <div class="pull-left">
                            <img src="dist/img/user2-160x160.jpg" class="img-circle" alt="User Image">
                          </div>
                          <h4>
                            Support Team
                            <small><i class="fa fa-clock-o"></i> 5 mins</small>
                          </h4>
                          <p>Why not buy a new awesome theme?</p>
                        </a>
                      </li><!-- end message --
                      <li>
                        <a href="#">
                          <div class="pull-left">
                            <img src="dist/img/user3-128x128.jpg" class="img-circle" alt="User Image">
                          </div>
                          <h4>
                            AdminLTE Design Team
                            <small><i class="fa fa-clock-o"></i> 2 hours</small>
                          </h4>
                          <p>Why not buy a new awesome theme?</p>
                        </a>
                      </li>
                      <li>
                        <a href="#">
                          <div class="pull-left">
                            <img src="dist/img/user4-128x128.jpg" class="img-circle" alt="User Image">
                          </div>
                          <h4>
                            Developers
                            <small><i class="fa fa-clock-o"></i> Today</small>
                          </h4>
                          <p>Why not buy a new awesome theme?</p>
                        </a>
                      </li>
                      <li>
                        <a href="#">
                          <div class="pull-left">
                            <img src="dist/img/user3-128x128.jpg" class="img-circle" alt="User Image">
                          </div>
                          <h4>
                            Sales Department
                            <small><i class="fa fa-clock-o"></i> Yesterday</small>
                          </h4>
                          <p>Why not buy a new awesome theme?</p>
                        </a>
                      </li>
                      <li>
                        <a href="#">
                          <div class="pull-left">
                            <img src="dist/img/user4-128x128.jpg" class="img-circle" alt="User Image">
                          </div>
                          <h4>
                            Reviewers
                            <small><i class="fa fa-clock-o"></i> 2 days</small>
                          </h4>
                          <p>Why not buy a new awesome theme?</p>
                        </a>
                      </li>
                    </ul>
                  </li>
                  <li class="footer"><a href="#">See All Messages</a></li>
                </ul>
              </li> -->

              <!-- Control Sidebar Toggle Button --
              <li>
                <a href="#" data-toggle="control-sidebar"><i class="fa fa-gears"></i></a>
              </li> -->
            </ul>
          </div>
        </nav>