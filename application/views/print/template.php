<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title)?html_escape($title):'Print' ?></title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-digital-pencak-silat.png') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/css/bootstrap.min.css') ?>">
    <script src="<?= base_url('assets/qrcode/js/qrcode.min.js') ?>"></script>
    <style>
        *{-webkit-print-color-adjust:exact !important; color-adjust:exact !important;}
        @page{ size: <?= $paper_size??'A4 landscape' ?>; margin:0; }
        body{ margin:0; }
    </style>
</head>
<body class="<?= html_escape($paper_size ?? 'A4') ?>">
<?php $this->load->view($main_view); ?>
</body>
</html>
