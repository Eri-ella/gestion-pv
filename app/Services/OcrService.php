<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Exception\ProcessStartFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class OcrService
{
    private ?bool $disponible = null;

    public function disponible(): bool
    {
        if ($this->disponible !== null) {
            return $this->disponible;
        }

        if (! config('ocr.enabled')) {
            return $this->disponible = false;
        }

        try {
            $process = new Process([$this->cheminTesseract(), '--version']);
            $process->setTimeout(5);
            $process->run();
        } catch (RuntimeException) {
            return $this->disponible = false;
        }

        return $this->disponible = $process->isSuccessful();
    }

    public function lire(string $cheminFichier): string
    {
        if (! config('ocr.enabled')) {
            throw new RuntimeException('La lecture OCR est désactivée.');
        }

        if (! is_file($cheminFichier)) {
            throw new RuntimeException('Le scan du PV est introuvable.');
        }

        return match (strtolower(pathinfo($cheminFichier, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg', 'png' => $this->lireImage($cheminFichier),
            'pdf' => $this->lirePdf($cheminFichier),
            default => throw new RuntimeException('Format de scan non pris en charge pour la lecture OCR.'),
        };
    }

    private function lireImage(string $cheminImage): string
    {
        $process = new Process([
            $this->cheminTesseract(),
            $cheminImage,
            'stdout',
            '-l',
            $this->langue(),
            '--psm',
            '6',
        ]);
        $process->setTimeout(120);

        try {
            $process->run();
        } catch (ProcessStartFailedException $exception) {
            throw new RuntimeException('Tesseract n’est pas disponible pour lire ce scan.', 0, $exception);
        } catch (ProcessTimedOutException $exception) {
            throw new RuntimeException('La lecture OCR a dépassé le délai de 120 secondes.', 0, $exception);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('La lecture OCR a échoué : '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }

    private function lirePdf(string $cheminPdf): string
    {
        $fichierTemporaire = tempnam(sys_get_temp_dir(), 'gestion-pv-ocr-');
        if ($fichierTemporaire === false) {
            throw new RuntimeException('Impossible de préparer la conversion temporaire du PDF.');
        }

        $imageTemporaire = $fichierTemporaire.'.png';

        try {
            if (! unlink($fichierTemporaire)) {
                throw new RuntimeException('Impossible de préparer la conversion temporaire du PDF.');
            }

            $process = new Process([
                'pdftoppm',
                '-f',
                '1',
                '-l',
                '1',
                '-singlefile',
                '-png',
                $cheminPdf,
                $fichierTemporaire,
            ]);
            $process->setTimeout(120);

            try {
                $process->run();
            } catch (ProcessStartFailedException $exception) {
                throw new RuntimeException('conversion PDF non disponible, utilisez une image', 0, $exception);
            } catch (ProcessTimedOutException $exception) {
                throw new RuntimeException('La conversion PDF a dépassé le délai de 120 secondes.', 0, $exception);
            }

            if (! $process->isSuccessful()) {
                throw new RuntimeException('La conversion PDF a échoué : '.trim($process->getErrorOutput()));
            }

            if (! is_file($imageTemporaire)) {
                throw new RuntimeException('La conversion PDF n’a pas produit d’image.');
            }

            return $this->lireImage($imageTemporaire);
        } finally {
            if (is_file($imageTemporaire)) {
                unlink($imageTemporaire);
            }

            if (is_file($fichierTemporaire)) {
                unlink($fichierTemporaire);
            }
        }
    }

    private function cheminTesseract(): string
    {
        $chemin = config('ocr.tesseract_path', 'tesseract');
        if (! is_string($chemin) || trim($chemin) === '') {
            throw new RuntimeException('Le chemin de Tesseract est invalide.');
        }

        return $chemin;
    }

    private function langue(): string
    {
        $langue = config('ocr.lang', 'fra');
        if (! is_string($langue) || trim($langue) === '') {
            throw new RuntimeException('La langue OCR est invalide.');
        }

        return $langue;
    }
}
