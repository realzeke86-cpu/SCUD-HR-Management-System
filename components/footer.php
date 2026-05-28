<?php // components/footer.php ?>
  </div><!-- /.content-area -->
</div><!-- /.main-content -->
</div><!-- /.app -->

<div id="toast-container"></div>

<script src="<?= htmlspecialchars(appPath('/assets/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= htmlspecialchars(appPath('/assets/js/app.js')) ?>"></script>
<?php if (!empty($extraJs)): ?>
<script src="<?= htmlspecialchars(appPath('/assets/js/' . $extraJs)) ?>"></script>
<?php endif; ?>
</body>
</html>
