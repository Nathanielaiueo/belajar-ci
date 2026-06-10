<?= $this->extend('layout') ?>
<?= $this->section('content') ?>
<h1> Profile Pengguna </h1>
        <ul>
            <li><strong>Username:</strong> <?php echo $_SESSION['username']; ?></li>
            <li><strong>Role:</strong> <?php echo $_SESSION['role']; ?></li>
            <li><strong>Email:</strong> <?php echo $_SESSION['email']; ?></li>
            <li><strong>Waktu Login:</strong> <?php echo $_SESSION['login_time']; ?></li>
            <li><strong>Status Login:</strong> <?php echo $_SESSION['status']; ?></li>
        </ul>
<?= $this->endSection() ?>