<!DOCTYPE html>
<html>
<head>
    <title>Excel Export & Import</title>
</head>
<body>
    <h2>Export Excel</h2>
    <a href="export.php">Download Excel</a>

    <h2>Import Excel</h2>
    <form action="import.php" method="post" enctype="multipart/form-data">
        <input type="file" name="excel_file" required>
        <button type="submit">Upload</button>
    </form>
</body>
</html>
