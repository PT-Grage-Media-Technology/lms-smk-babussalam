<?php
// Pastikan response code HTTP tetap 403 Forbidden
http_response_code(403);

$ip_address = '127.0.0.1';
if (isset($_SERVER['HTTP_CF_CONNECTING_IP'])) {
    $ip_address = $_SERVER['HTTP_CF_CONNECTING_IP'];
} elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
} elseif (isset($_SERVER['REMOTE_ADDR'])) {
    $ip_address = $_SERVER['REMOTE_ADDR'];
}

$req_raw = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/files/exploit.php';
$requested_uri = htmlspecialchars($req_raw, ENT_QUOTES, 'UTF-8');
$parsed_path = parse_url($req_raw, PHP_URL_PATH);
$filename = basename($parsed_path ? $parsed_path : 'exploit.php');
$is_vhost = (stripos($req_raw, '/lms-smkdipo') === false);
$home_url = $is_vhost ? '/' : '/lms-smkdipo/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MINGW64:/d/laragon/www/lms-smkdipo/files</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Exact Git Bash Font Stack & Selection */
        body {
            font-family: Consolas, "Liberation Mono", Menlo, Courier, monospace;
            background-color: #0c0c0c;
            color: #cccccc;
        }
        ::selection {
            background-color: #ffffff;
            color: #000000;
        }
        /* Windows MinTTY Titlebar Colors */
        .gitbash-titlebar {
            background-color: #202020;
            border-bottom: 1px solid #333333;
        }
        .gitbash-btn-close:hover {
            background-color: #e81123 !important;
            color: white !important;
        }
        .gitbash-btn:hover {
            background-color: #383838;
        }
        /* Custom scrollbar ala Git Bash / Windows Terminal */
        .terminal-scroll::-webkit-scrollbar {
            width: 10px;
        }
        .terminal-scroll::-webkit-scrollbar-track {
            background: #000000;
        }
        .terminal-scroll::-webkit-scrollbar-thumb {
            background: #333333;
        }
        .terminal-scroll::-webkit-scrollbar-thumb:hover {
            background: #555555;
        }
        .terminal-input {
            caret-color: #cccccc;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-0 sm:p-4 select-text">

    <!-- Window Container (Git Bash Window) -->
    <div class="w-full max-w-5xl h-screen sm:h-[650px] bg-black sm:border sm:border-[#333333] sm:rounded-lg shadow-2xl flex flex-col overflow-hidden">
        
        <!-- Git Bash Windows Title Bar -->
        <div class="gitbash-titlebar h-9 flex items-center justify-between px-3 select-none flex-shrink-0">
            <!-- Left: Git Icon + Title -->
            <div class="flex items-center gap-2 text-xs text-[#cccccc] font-sans truncate">
                <!-- Git Bash Icon (Orange rhombus with branches) -->
                <svg class="w-4 h-4 flex-shrink-0" viewBox="0 0 32 32">
                    <path fill="#F05032" d="M31.2 14.6L17.4 0.8c-1-1-2.7-1-3.7 0L10.9 3.6l4.6 4.6c1.1-.4 2.4-.1 3.2.7.9.9 1.1 2.2.7 3.3l4.5 4.5c1.1-.4 2.4-.1 3.3.7 1.3 1.3 1.3 3.3 0 4.6-1.3 1.3-3.3 1.3-4.6 0-1-.9-1.2-2.3-.7-3.4l-4.2-4.2v9c.3.2.6.4.8.7 1.3 1.3 1.3 3.3 0 4.6-1.3 1.3-3.3 1.3-4.6 0-1.3-1.3-1.3-3.3 0-4.6.4-.4.8-.6 1.3-.7v-9c-.5-.1-.9-.4-1.3-.7-.9-.9-1.1-2.3-.6-3.4L8.1 6.4 0.8 13.7c-1 1-1 2.7 0 3.7l13.8 13.8c1 1 2.7 1 3.7 0l12.9-12.9c1-1 1-2.7 0-3.7z"/>
                </svg>
                <span class="truncate">MINGW64:/d/laragon/www/lms-smkdipo/files</span>
            </div>

            <!-- Right: Windows Controls (Min, Max, Close) -->
            <div class="flex items-center h-full -mr-3">
                <button onclick="handleTitleBtn('min')" class="gitbash-btn w-11 h-full flex items-center justify-center text-[#aaaaaa] hover:text-white transition">
                    <svg class="w-2.5 h-2.5" viewBox="0 0 10 1"><rect width="10" height="1" fill="currentColor"/></svg>
                </button>
                <button onclick="handleTitleBtn('max')" class="gitbash-btn w-11 h-full flex items-center justify-center text-[#aaaaaa] hover:text-white transition">
                    <svg class="w-2.5 h-2.5" viewBox="0 0 10 10"><rect width="10" height="10" fill="none" stroke="currentColor" stroke-width="1"/></svg>
                </button>
                <button onclick="handleTitleBtn('close')" class="gitbash-btn-close w-11 h-full flex items-center justify-center text-[#aaaaaa] transition">
                    <svg class="w-2.5 h-2.5" viewBox="0 0 10 10"><path d="M0 0L10 10M10 0L0 10" stroke="currentColor" stroke-width="1.2"/></svg>
                </button>
            </div>
        </div>

        <!-- Git Bash Terminal Body -->
        <div id="terminal-body" class="flex-1 bg-black p-3 sm:p-4 overflow-y-auto terminal-scroll text-sm leading-relaxed cursor-text" onclick="focusTerminal()">
            
            <!-- Banner Awal / Notice 403 -->
            <div class="mb-4 text-[#888888] space-y-1">
                <div>Welcome to Git for Windows (64-bit) [SMK DIPO SECURITY TRAP v2.43.0]</div>
                <div>HTTP Status: <span class="text-[#e06c75] font-bold">403 Forbidden (Access Denied)</span></div>
                <div>Target File: <span class="text-[#e5c07b] font-bold"><?= $requested_uri ?></span></div>
                <div>Client IP  : <span class="text-[#98c379] font-bold"><?= $ip_address ?></span></div>
                <div class="text-[#5c6370]">--------------------------------------------------------------------------------</div>
                <div class="text-[#cccccc]">Type <span class="text-[#e5c07b] font-bold">help</span>, <span class="text-[#98c379] font-bold">ls</span>, <span class="text-[#61afef] font-bold">git status</span>, or <span class="text-[#e06c75] font-bold">taubat</span> to interact with this shell.</div>
                <div class="text-[#5c6370]">--------------------------------------------------------------------------------</div>
            </div>

            <!-- Command Output History -->
            <div id="command-history" class="space-y-3"></div>

            <!-- Active Prompt (Exact Git Bash Styling) -->
            <div class="mt-2 space-y-0.5" id="active-prompt-box">
                <!-- Line 1: user@PC MINGW64 /path (branch) -->
                <div class="flex flex-wrap items-center gap-x-2 text-xs sm:text-sm leading-tight select-none">
                    <span class="text-[#98c379] font-bold">heker@SMK-DIPO-PC</span>
                    <span class="text-[#c678dd] font-bold">MINGW64</span>
                    <span class="text-[#e5c07b] font-bold">/d/laragon/www/lms-smkdipo/files</span>
                    <span class="text-[#56b6c2] font-bold">(master)</span>
                </div>
                <!-- Line 2: $ input -->
                <div class="flex items-center gap-1.5 text-xs sm:text-sm leading-tight">
                    <span class="text-[#cccccc] font-bold select-none">$</span>
                    <input type="text" 
                           id="terminal-input" 
                           autocomplete="off" 
                           spellcheck="false" 
                           autofocus
                           class="flex-1 bg-transparent border-none outline-none text-[#cccccc] font-mono text-xs sm:text-sm p-0 m-0 focus:ring-0 terminal-input">
                </div>
            </div>

        </div>

    </div>

    <!-- Script Logika Git Bash Emulation -->
    <script>
        const input = document.getElementById('terminal-input');
        const historyContainer = document.getElementById('command-history');
        const terminalBody = document.getElementById('terminal-body');
        const targetFilename = '<?= addslashes($filename) ?>';
        const homeUrl = '<?= addslashes($home_url) ?>';
        const historyList = [];
        let historyIndex = -1;

        function focusTerminal() {
            if (input) input.focus();
        }

        function handleTitleBtn(type) {
            if (type === 'close') {
                if (confirm('Tutup terminal dan kembali ke Beranda LMS?')) {
                    window.location.href = homeUrl;
                }
            } else if (type === 'min') {
                alert('Terminal diminimalkan (tapi tetep ketahuan heker lokalnya).');
            } else {
                alert('Mode Fullscreen Git Bash.');
            }
        }

        // Git Bash Commands Handler
        const commands = {
            'help': () => `
GNU bash, version 5.2.15(1)-release (x86_64-pc-msys)
These shell commands are defined internally. Type 'help' to see this list.

  <span class="text-[#98c379]">ls</span> [flags]             List directory contents
  <span class="text-[#61afef]">git</span> &lt;command&gt;           Git version control system
  <span class="text-[#e5c07b]">pwd</span>                     Print name of current working directory
  <span class="text-[#e5c07b]">whoami</span>                  Print effective current user
  <span class="text-[#98c379]">cat</span> &lt;file&gt;              Concatenate and print files
  <span class="text-[#e06c75]">rm</span> -rf /                Attempt to delete files
  <span class="text-[#c678dd]">clear</span>                   Clear the terminal screen
  <span class="text-[#e06c75]">taubat</span> / <span class="text-[#e06c75]">exit</span>           Surrender and redirect to LMS home
`,
            'ls': () => `
<div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
  <span class="text-[#61afef] font-bold">.git/</span>
  <span class="text-[#61afef] font-bold">foto_siswa/</span>
  <span class="text-[#61afef] font-bold">foto_pegawai/</span>
  <span class="text-[#98c379] font-bold">.htaccess</span>
  <span class="text-[#e06c75] font-bold">${targetFilename}</span>
  <span class="text-[#cccccc]">kunci_jawaban_guru.pdf</span>
  <span class="text-[#cccccc]">tugas_harian_siswa.docx</span>
  <span class="text-[#cccccc]">raport_semester.xlsx</span>
</div>
`,
            'ls -la': () => `
total 42
drwxr-xr-x 1 heker 197121     0 Oct 22 21:20 <span class="text-[#61afef] font-bold">.</span>
drwxr-xr-x 1 heker 197121     0 Oct 22 21:20 <span class="text-[#61afef] font-bold">..</span>
drwxr-xr-x 1 heker 197121     0 Oct 22 21:20 <span class="text-[#61afef] font-bold">.git</span>
-rw-r--r-- 1 heker 197121  1248 Oct 22 21:18 <span class="text-[#98c379] font-bold">.htaccess</span>
-rw-r--r-- 1 heker 197121   382 Oct 22 21:20 <span class="text-[#e06c75] font-bold">${targetFilename}</span>
-rw-r--r-- 1 heker 197121 45092 Oct 20 08:30 kunci_jawaban_guru.pdf
-rw-r--r-- 1 heker 197121 12384 Oct 19 14:15 tugas_harian_siswa.docx
`,
            'dir': () => commands['ls'](),
            'pwd': () => `/d/laragon/www/lms-smkdipo/files`,
            'whoami': () => `heker-lokal-tertangkap-cctv`,
            'git status': () => `
On branch master
Your branch is up to date with 'origin/master'.

Changes not staged for commit:
  (use "git add &lt;file&gt;..." to update what will be committed)
  (use "git restore &lt;file&gt;..." to discard changes in working directory)
	<span class="text-[#e06c75]">modified:   ${targetFilename} (INTRUSION ATTEMPT BLOCKED)</span>

Untracked files:
  (use "git add &lt;file&gt;..." to include in what will be committed)
	<span class="text-[#e06c75]">surat_peringatan_bk.pdf</span>

no changes added to commit (use "git commit -a")
`,
            'git push': () => `
fatal: remote error: You do not have permission to push malicious shells to SMK DIPO LMS.
Incident logged to: https://github.com/smkdipo/pelanggaran-heker.git
`,
            'git pull': () => `
Already up to date. (And already blocked by .htaccess)
`,
            'git log': () => `
<span class="text-[#e5c07b]">commit a1b2c3d4e5f67890 (HEAD -> master, origin/master)</span>
Author: Tim Cyber SMK Dipo &lt;admin@smkdipo.sch.id&gt;
Date:   Wed Oct 22 21:00:00 2026 +0700

    security: pasang gembok .htaccess anti-rce php2shell di seluruh folder upload
`,
            'uname -a': () => `
MINGW64_NT-10.0-22631 SMK-DIPO-PC 3.4.10-8787.x86_64 2026-10-22 08:30 UTC x86_64 Msys
`,
            'rm -rf /': () => `
rm: it is dangerous to operate recursively on '/'
rm: use --no-preserve-root to override this failsafe (tapi bohong wkwk tetep gabisa)
`,
            'taubat': () => {
                setTimeout(() => window.location.href = homeUrl, 1200);
                return `<span class="text-[#98c379]">Alhamdulillah, pilihan tepat. Mengarahkan kembali ke halaman utama LMS SMK Dipo...</span>`;
            },
            'exit': () => commands['taubat']()
        };

        // Event listener ketikan
        input.addEventListener('keydown', function(e) {
            // History Navigasi (Arrow Up / Down)
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (historyList.length > 0) {
                    if (historyIndex === -1) historyIndex = historyList.length - 1;
                    else if (historyIndex > 0) historyIndex--;
                    input.value = historyList[historyIndex] || '';
                }
                return;
            } else if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (historyList.length > 0 && historyIndex !== -1) {
                    if (historyIndex < historyList.length - 1) {
                        historyIndex++;
                        input.value = historyList[historyIndex] || '';
                    } else {
                        historyIndex = -1;
                        input.value = '';
                    }
                }
                return;
            }

            // Eksekusi Command saat Enter
            if (e.key === 'Enter') {
                const rawCmd = input.value;
                const cmd = rawCmd.trim();
                input.value = '';

                if (cmd.length > 0) {
                    historyList.push(cmd);
                    historyIndex = -1;
                }

                if (cmd.toLowerCase() === 'clear') {
                    historyContainer.innerHTML = '';
                    return;
                }

                // Render baris prompt Git Bash sebelumnya ke history
                const entry = document.createElement('div');
                entry.className = 'space-y-0.5';

                entry.innerHTML = `
                    <div class="flex flex-wrap items-center gap-x-2 text-xs sm:text-sm leading-tight select-none">
                        <span class="text-[#98c379] font-bold">heker@SMK-DIPO-PC</span>
                        <span class="text-[#c678dd] font-bold">MINGW64</span>
                        <span class="text-[#e5c07b] font-bold">/d/laragon/www/lms-smkdipo/files</span>
                        <span class="text-[#56b6c2] font-bold">(master)</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-xs sm:text-sm leading-tight">
                        <span class="text-[#cccccc] font-bold select-none">$</span>
                        <span class="text-white">${escapeHtml(cmd)}</span>
                    </div>
                `;

                const outputDiv = document.createElement('div');
                outputDiv.className = 'text-xs sm:text-sm text-[#cccccc] whitespace-pre-wrap';

                const lower = cmd.toLowerCase();

                if (commands[lower]) {
                    outputDiv.innerHTML = commands[lower]();
                } else if (lower.startsWith('cat ')) {
                    const fileTarget = cmd.substring(4).trim();
                    if (fileTarget.toLowerCase() === targetFilename.toLowerCase() || fileTarget.includes('php')) {
                        outputDiv.innerHTML = `&lt;?php
// GAGAL TOTAL: File ${escapeHtml(fileTarget)} tidak dapat dieksekusi!
// Folder ini dilindungi oleh aturan .htaccess Apache anti-RCE.
// Silakan hubungi Guru BK untuk mendapatkan izin eksekusi.
?&gt;`;
                    } else if (fileTarget === 'kunci_jawaban_guru.pdf') {
                        outputDiv.innerHTML = `%PDF-1.4 [ERROR: Jawaban dienkripsi dengan Doa Ibu]`;
                    } else {
                        outputDiv.innerHTML = `cat: ${escapeHtml(fileTarget)}: No such file or directory`;
                    }
                } else if (cmd === '') {
                    outputDiv.innerHTML = '';
                } else {
                    outputDiv.innerHTML = `bash: ${escapeHtml(cmd)}: command not found. Type 'help' for available commands.`;
                }

                entry.appendChild(outputDiv);
                historyContainer.appendChild(entry);

                // Auto-scroll ke bawah
                terminalBody.scrollTop = terminalBody.scrollHeight;
            }
        });

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        window.addEventListener('load', focusTerminal);
    </script>
</body>
</html>
