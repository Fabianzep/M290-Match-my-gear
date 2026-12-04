<?php
/**
 * Kunde löschen (DELETE). Inventareinträge werden per CASCADE mitgelöscht.
 * Kunden mit Bestellungen können nicht gelöscht werden (ON DELETE RESTRICT).
 */
require_once __DIR__ . '/inc/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('kunden.php');
}
csrf_check();
$id = int_param($_POST, 'id');

try {
    $stmt = query('DELETE FROM kunden WHERE KundenNr = :id', ['id' => $id]);
    flash($stmt->rowCount() ? 'Kunde wurde gelöscht.' : 'Kunde nicht gefunden.', $stmt->rowCount() ? 'ok' : 'error');
} catch (PDOException $e) {
    if (!is_fk_error($e)) {
        throw $e;
    }
    flash('Der Kunde hat Bestellungen und kann deshalb nicht gelöscht werden.', 'warn');
}
redirect('kunden.php');
