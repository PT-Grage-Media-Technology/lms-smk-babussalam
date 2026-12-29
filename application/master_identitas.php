<?php
if (!isset($_GET['act']) || $_GET['act'] == '') {

    if (isset($_POST['update'])) {

        $logo_name = '';
        $upload_dir = dirname(__DIR__) . '/images/logo/';

        // Ambil nama logo lama
        $old_logo = !empty($_POST['old_logo']) ? $_POST['old_logo'] : '';

        if (!empty($_FILES['logo']['name'])) {

            $tmp_name = $_FILES['logo']['tmp_name'];
            $orig_name = $_FILES['logo']['name'];
            if (is_video_or_audio_file($orig_name, $tmp_name)) {
                show_sweetalert_error('Upload Gagal!', 'File video dan audio tidak diperbolehkan! Hanya foto/gambar yang diizinkan.');
            }
            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($ext, $allowed)) {

                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                // Simpan selalu dengan nama file tetap logo.png (konversi ke PNG via GD agar valid untuk JPG/GIF juga)
                $logo_name = 'logo.png';
                $target_path = $upload_dir . $logo_name;
                $saved = false;

                if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
                    $raw_img = @file_get_contents($tmp_name);
                    if ($raw_img !== false) {
                        $img = @imagecreatefromstring($raw_img);
                        if ($img !== false) {
                            imagealphablending($img, false);
                            imagesavealpha($img, true);
                            $saved = @imagepng($img, $target_path);
                            imagedestroy($img);
                        }
                    }
                }

                if (!$saved) {
                    if ($ext !== 'png') {
                        $logo_name = 'logo.' . $ext;
                        $target_path = $upload_dir . $logo_name;
                    }
                    $saved = move_uploaded_file($tmp_name, $target_path);
                }

                if ($saved) {
                    // Hapus logo lama hanya jika namanya berbeda dari logo baru
                    if (!empty($old_logo) && $old_logo !== $logo_name && file_exists($upload_dir . $old_logo)) {
                        @unlink($upload_dir . $old_logo);
                    }
                } else {
                    $logo_name = '';
                    show_sweetalert_error('Upload Gagal!', 'Gagal upload file logo!');
                }

            } else {
                show_sweetalert_error('Upload Gagal!', 'Format file logo tidak diizinkan (hanya JPG/PNG/GIF)');
            }
        }

        $logo_update = (!empty($logo_name)) ? ", logo = '$logo_name'" : "";
        $is_admin_role = (isset($_SESSION['level']) && ($_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin'));
        $jam_masuk_update = "";
        if ($is_admin_role && isset($_POST['jam_masuk']) && trim($_POST['jam_masuk']) !== '') {
            $jam_masuk_val = trim($_POST['jam_masuk']);
            if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jam_masuk_val)) {
                if (strlen($jam_masuk_val) === 5) {
                    $jam_masuk_val .= ':00';
                }
                $jam_masuk_update = ", jam_masuk = '" . mysql_real_escape_string($jam_masuk_val) . "'";
            }
        }

        $query = "UPDATE rb_identitas_sekolah SET 
                    nama_sekolah = '".mysql_real_escape_string($_POST['a'])."',
                    npsn = '".mysql_real_escape_string($_POST['b'])."',
                    nss = '".mysql_real_escape_string($_POST['c'])."',
                    alamat_sekolah = '".mysql_real_escape_string($_POST['d'])."',
                    kode_pos = '".mysql_real_escape_string($_POST['e'])."',
                    no_telpon = '".mysql_real_escape_string($_POST['f'])."',
                    kelurahan = '".mysql_real_escape_string($_POST['g'])."',
                    kecamatan = '".mysql_real_escape_string($_POST['h'])."',
                    kabupaten_kota = '".mysql_real_escape_string($_POST['i'])."',
                    provinsi = '".mysql_real_escape_string($_POST['j'])."',
                    website = '".mysql_real_escape_string($_POST['k'])."',
                    email = '".mysql_real_escape_string($_POST['l'])."',
                    ketua_panitia_pkl = '".mysql_real_escape_string(isset($_POST['ketua_panitia_pkl']) ? trim($_POST['ketua_panitia_pkl']) : '')."',
                    waka_hubungan_industri = '".mysql_real_escape_string(isset($_POST['waka_hubungan_industri']) ? trim($_POST['waka_hubungan_industri']) : '')."',
                    latitude = '".mysql_real_escape_string($_POST['latitude'])."',
                    longitude = '".mysql_real_escape_string($_POST['longitude'])."',
                    radius = '".intval($_POST['radius'])."'
                    $jam_masuk_update
                    $logo_update
                    WHERE id_identitas_sekolah='".intval($_POST['id'])."'";

        $result = mysql_query($query);

        if (!$result) {
            show_sweetalert_error('Gagal Simpan!', 'MySQL ERROR: ' . mysql_error());
        } else {
            show_sweetalert_success('Berhasil!', 'Identitas sekolah berhasil diperbarui!', 'index.php?view=identitas');
        }
    }

    // Ambil data terakhir
    $edit = mysql_query("SELECT * FROM rb_identitas_sekolah ORDER BY id_identitas_sekolah DESC LIMIT 1");
    $s = mysql_fetch_array($edit);
    $is_admin_role = (isset($_SESSION['level']) && ($_SESSION['level'] == 'superuser' || $_SESSION['level'] == 'admin'));
    $jam_masuk_display = !empty($s['jam_masuk']) ? substr($s['jam_masuk'], 0, 5) : '07:00';

    echo "<div class='col-md-12'>
            <div class='box box-info'>
              <div class='box-header with-border'>
                <h3 class='box-title'>Data Identitas Sekolah</h3>
              </div>
              <div class='box-body'>
                <form method='POST' class='form-horizontal' action='' enctype='multipart/form-data'>
                  <div class='col-md-12'>
                    <table class='table table-condensed table-bordered'>
                      <tbody>
                      <input type='hidden' name='id' value='$s[id_identitas_sekolah]'>
                      <input type='hidden' name='old_logo' value='$s[logo]'>
                      <tr><th width='140px'>Nama Sekolah</th><td><input type='text' class='form-control' name='a' value='$s[nama_sekolah]'></td></tr>
                      <tr><th>NPSN</th><td><input type='text' class='form-control' name='b' value='$s[npsn]'></td></tr>
                      <tr><th>NSS</th><td><input type='text' class='form-control' name='c' value='$s[nss]'></td></tr>
                      <tr><th>Alamat Sekolah</th><td><input type='text' class='form-control' name='d' value='$s[alamat_sekolah]'></td></tr>
                      <tr><th>Kode Pos</th><td><input type='text' class='form-control' name='e' value='$s[kode_pos]'></td></tr>
                      <tr><th>No Telepon</th><td><input type='text' class='form-control' name='f' value='$s[no_telpon]'></td></tr>
                      <tr><th>Kelurahan</th><td><input type='text' class='form-control' name='g' value='$s[kelurahan]'></td></tr>
                      <tr><th>Kecamatan</th><td><input type='text' class='form-control' name='h' value='$s[kecamatan]'></td></tr>
                      <tr><th>Kabupaten / Kota</th><td><input type='text' class='form-control' name='i' value='$s[kabupaten_kota]'></td></tr>
                      <tr><th>Provinsi</th><td><input type='text' class='form-control' name='j' value='$s[provinsi]'></td></tr>
                      <tr><th>Website</th><td><input type='text' class='form-control' name='k' value='$s[website]'></td></tr>
                      <tr><th>Email</th><td><input type='text' class='form-control' name='l' value='$s[email]'></td></tr>
                      <tr><th>Ketua Panitia PKL</th><td><input type='text' class='form-control' name='ketua_panitia_pkl' value='".htmlspecialchars(isset($s['ketua_panitia_pkl']) ? $s['ketua_panitia_pkl'] : '', ENT_QUOTES)."' placeholder='Masukkan nama Ketua Panitia PKL'></td></tr>
                      <tr><th>Wakil Kepala Hubungan Industri</th><td><input type='text' class='form-control' name='waka_hubungan_industri' value='".htmlspecialchars(isset($s['waka_hubungan_industri']) ? $s['waka_hubungan_industri'] : '', ENT_QUOTES)."' placeholder='Masukkan nama Wakil Kepala Hubungan Industri'></td></tr>
                      <tr>
                        <th>Pilih Lokasi di Peta</th>
                        <td>
                          <link rel='stylesheet' href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css' />
                          <script src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'></script>
                          <div style='margin-bottom: 10px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center;'>
                            <div class='input-group input-group-sm' style='width: 320px;'>
                              <input type='text' id='search_place_iden' class='form-control' placeholder='Cari tempat (cth: SMK Babussalam, Panguragan)...'>
                              <span class='input-group-btn'>
                                <button type='button' class='btn btn-info btn-flat' id='btn_search_iden'>
                                  <i class='fa fa-search'></i> Cari
                                </button>
                              </span>
                            </div>
                            <button type='button' class='btn btn-sm btn-default' id='btn-iden-location'>
                              <i class='fa fa-crosshairs'></i> Lokasi Saya
                            </button>
                            <span style='color: #666; font-size: 12px;'>
                              <i class='fa fa-info-circle'></i> Cari nama tempat atau klik/geser marker pada peta.
                            </span>
                          </div>
                          <div id='map-iden-picker' style='height: 320px; width: 100%; border-radius: 4px; border: 1px solid #ccc; background: #e5e3df;'></div>
                        </td>
                      </tr>
                      <tr><th>Latitude (GPS)</th><td><input type='text' class='form-control' name='latitude' id='iden_latitude' value='$s[latitude]' placeholder='Contoh: -6.2088'></td></tr>
                      <tr><th>Longitude (GPS)</th><td><input type='text' class='form-control' name='longitude' id='iden_longitude' value='$s[longitude]' placeholder='Contoh: 106.8456'></td></tr>
                      <tr><th>Radius Harian (Meter)</th><td><input type='number' class='form-control' name='radius' id='iden_radius' value='".($s['radius'] != '' ? $s['radius'] : '100')."' placeholder='Contoh: 100'></td></tr>
                      <tr><th>Jam Masuk Guru (WIB)</th><td>";
    if ($is_admin_role) {
        echo "<input type='time' class='form-control' style='max-width:200px;' name='jam_masuk' id='iden_jam_masuk' value='".htmlspecialchars($jam_masuk_display)."' required>
              <small style='display:block; color:#777; margin-top:4px;'>Batas jam masuk untuk validasi ketepatan waktu absensi kehadiran guru (hanya dapat diatur oleh Admin).</small>";
    } else {
        echo "<input type='time' class='form-control' style='max-width:200px;' value='".htmlspecialchars($jam_masuk_display)."' readonly disabled>
              <small style='display:block; color:#d9534f; margin-top:4px;'><i class='fa fa-lock'></i> Hanya Administrator yang dapat mengubah jam masuk guru.</small>";
    }
    echo "</td></tr>
                      <tr><th>Logo Sekolah</th>
                          <td>";
    if (!empty($s['logo'])) {
        $logo_file_path = dirname(__DIR__) . '/images/logo/' . $s['logo'];
        $logo_ver = file_exists($logo_file_path) ? filemtime($logo_file_path) : time();
        echo "<div style='margin-bottom:15px;'>
                <label>Logo saat ini:</label><br>
                <img src='../images/logo/$s[logo]?v=$logo_ver' height='90' style='border:1px solid #ccc; padding:5px; background:#fff'>
              </div>";
    }
    echo "<input type='file' class='form-control' name='logo' accept='.png,.jpg,.jpeg,.gif'>
          <small style='display:block; color:#777; margin-top:5px;'>Mendukung Foto/Logo (PNG, JPG, GIF). Maksimal 2MB. <strong>(Video & Audio Tidak Diperbolehkan)</strong></small></td></tr>
                      </tbody>
                    </table>
                  </div>
                  <div class='box-footer'>
                    <button type='submit' name='update' class='btn btn-info'>Update</button>
                    <a href='index.php?view=identitas'><button type='button' class='btn btn-default pull-right'>Cancel</button></a>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <script type='text/javascript'>
          $(document).ready(function() {
            var defaultLat = parseFloat($('#iden_latitude').val()) || -6.2088;
            var defaultLng = parseFloat($('#iden_longitude').val()) || 106.8456;
            var defaultRadius = parseInt($('#iden_radius').val()) || 100;

            var map = L.map('map-iden-picker').setView([defaultLat, defaultLng], 16);

            L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
              maxZoom: 20,
              subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
              attribution: '© Google Maps'
            }).addTo(map);

            var marker = L.marker([defaultLat, defaultLng], { draggable: true }).addTo(map);
            var circle = L.circle([defaultLat, defaultLng], {
              color: '#00c0ef',
              fillColor: '#00c0ef',
              fillOpacity: 0.25,
              radius: defaultRadius
            }).addTo(map);

            function updateCoords(lat, lng) {
              $('#iden_latitude').val(lat.toFixed(6));
              $('#iden_longitude').val(lng.toFixed(6));
              marker.setLatLng([lat, lng]);
              circle.setLatLng([lat, lng]);
            }

            map.on('click', function(e) {
              updateCoords(e.latlng.lat, e.latlng.lng);
            });

            marker.on('dragend', function(e) {
              var latlng = marker.getLatLng();
              updateCoords(latlng.lat, latlng.lng);
            });

            $('#iden_latitude, #iden_longitude').on('input change', function() {
              var lat = parseFloat($('#iden_latitude').val());
              var lng = parseFloat($('#iden_longitude').val());
              if (!isNaN(lat) && !isNaN(lng)) {
                map.setView([lat, lng], map.getZoom());
                marker.setLatLng([lat, lng]);
                circle.setLatLng([lat, lng]);
              }
            });

            $('#iden_radius').on('input change', function() {
              var r = parseInt($(this).val()) || 0;
              circle.setRadius(r);
            });

            function searchLocation(query) {
              if (!query || query.trim() === '') return;
              var btn = $('#btn_search_iden');
              btn.prop('disabled', true).html('<i class=\"fa fa-spinner fa-spin\"></i>');
              $.ajax({
                url: 'https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(query),
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                  btn.prop('disabled', false).html('<i class=\"fa fa-search\"></i> Cari');
                  if (res && res.length > 0) {
                    var lat = parseFloat(res[0].lat);
                    var lon = parseFloat(res[0].lon);
                    map.setView([lat, lon], 16);
                    updateCoords(lat, lon);
                  } else {
                    if (typeof Swal !== 'undefined') {
                      Swal.fire('Lokasi Tidak Ditemukan', 'Lokasi ' + query + ' tidak ditemukan. Coba ketik nama tempat yang lebih spesifik.', 'warning');
                    } else {
                      alert('Lokasi ' + query + ' tidak ditemukan. Coba ketik nama tempat yang lebih spesifik.');
                    }
                  }
                },
                error: function() {
                  btn.prop('disabled', false).html('<i class=\"fa fa-search\"></i> Cari');
                  if (typeof Swal !== 'undefined') {
                    Swal.fire('Gagal', 'Gagal mencari lokasi.', 'error');
                  } else {
                    alert('Gagal mencari lokasi.');
                  }
                }
              });
            }

            $('#btn_search_iden').on('click', function() {
              searchLocation($('#search_place_iden').val());
            });

            $('#search_place_iden').on('keypress', function(e) {
              if (e.which === 13) {
                e.preventDefault();
                searchLocation($(this).val());
              }
            });

            $('#btn-iden-location').on('click', function() {
              if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(pos) {
                  var lat = pos.coords.latitude;
                  var lng = pos.coords.longitude;
                  map.setView([lat, lng], 17);
                  updateCoords(lat, lng);
                }, function() {
                  if (typeof Swal !== 'undefined') {
                    Swal.fire('Akses GPS Gagal', 'Gagal mengambil lokasi Anda. Pastikan izin GPS diaktifkan.', 'warning');
                  } else {
                    alert('Gagal mengambil lokasi Anda. Pastikan izin GPS diaktifkan.');
                  }
                });
              }
            });

            setTimeout(function() {
              map.invalidateSize();
            }, 400);
          });
          </script>";
}
?>
