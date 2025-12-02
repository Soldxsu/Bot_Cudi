<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-graph-up me-2"></i>
                    Resumen General
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-6">
                        <div class="text-center">
                            <h3 class="text-primary"><?= count($carreras) ?></h3>
                            <p class="text-muted">Carreras</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center">
                            <h3 class="text-success"><?= count($universidades) ?></h3>
                            <p class="text-muted">Universidades</p>
                        </div>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-6">
                        <div class="text-center">
                            <h3 class="text-info"><?= count($inscripciones) ?></h3>
                            <p class="text-muted">Inscripciones</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="text-center">
                            <h3 class="text-warning"><?= count($coordinadores) ?></h3>
                            <p class="text-muted">Coordinadores</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-shield-lock me-2"></i>
                    Cambiar Contraseña
                </h5>
            </div>
            <div class="card-body">
                <?php if ($mensaje_pass): ?>
                    <div class="<?= strpos($mensaje_pass, 'correcta') !== false ? 'alert alert-success' : 'alert alert-danger' ?>">
                        <i class="bi bi-<?= strpos($mensaje_pass, 'correcta') !== false ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
                        <?= htmlspecialchars($mensaje_pass) ?>
                    </div>
                <?php endif; ?>
                
                <form method="post">
                    <div class="mb-3">
                        <label for="pass_actual" class="form-label">Contraseña actual:</label>
                        <input type="password" id="pass_actual" class="form-control" name="pass_actual" required>
                    </div>
                    <div class="mb-3">
                        <label for="pass_nueva" class="form-label">Nueva contraseña:</label>
                        <input type="password" id="pass_nueva" class="form-control" name="pass_nueva" required>
                    </div>
                    <div class="mb-3">
                        <label for="pass_nueva2" class="form-label">Repetir nueva contraseña:</label>
                        <input type="password" id="pass_nueva2" class="form-control" name="pass_nueva2" required>
                    </div>
                    <button type="submit" name="cambiar_pass" class="btn btn-primary">
                        <i class="bi bi-key me-1"></i>
                        Cambiar contraseña
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <!-- Aquí estaba la tarjeta de Gestión de Base de Datos, ahora eliminada -->
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-clock-history me-2"></i>
                    Historial de Cambios
                </h5>
            </div>
            <div class="card-body">
                <div class="logs" style="max-height: 300px; overflow-y: auto;">
                    <?php
                    if (file_exists('logs_admin.txt')) {
                        $lines = array_reverse(file('logs_admin.txt'));
                        $lines = array_slice($lines, 0, 20);
                        foreach ($lines as $line) {
                            echo '<div class="logline border-bottom py-1">' . htmlspecialchars($line) . '</div>';
                        }
                    } else {
                        echo '<p class="text-muted"><i class="bi bi-info-circle me-2"></i>No hay historial de cambios.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div> 