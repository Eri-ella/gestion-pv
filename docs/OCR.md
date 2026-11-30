# Lecture OCR des scans de PV

La lecture OCR est facultative et désactivée par défaut. Elle préremplit un aperçu modifiable : aucun résultat n'est enregistré sans confirmation.

## Installation sous Windows

1. Installez Tesseract OCR et son modèle français `fra.traineddata`.
2. Vérifiez que `tesseract --version` fonctionne et que `tesseract --list-langs` affiche `fra`. Sinon, renseignez le chemin complet vers `tesseract.exe`.
3. Pour lire les scans PDF, installez Poppler et ajoutez son dossier `bin` au `PATH`. Vérifiez avec `pdftoppm -v`. Sans Poppler, la lecture des images reste disponible, mais les PDF ne peuvent pas être convertis.

Ajoutez ensuite ces valeurs au fichier `.env` :

```dotenv
OCR_ENABLED=true
TESSERACT_PATH="C:\Program Files\Tesseract-OCR\tesseract.exe"
OCR_LANG=fra
```

Le chemin ci-dessus est un exemple ; adaptez-le à l'emplacement de votre installation. Après toute modification du `.env`, exécutez `php artisan config:clear`.

L'option reste inactive tant que `OCR_ENABLED` vaut `false` ou n'est pas défini. Le bouton apparaît uniquement pour un PV avec un scan lorsque Tesseract répond. Un agent de scolarité peut traiter les brouillons ; seul un administrateur peut confirmer l'import dans un PV validé ou archivé. Ces dérogations sont journalisées.

## Utilisation

Depuis la fiche d'un PV avec scan, cliquez sur **Lire le scan (OCR)**. Vérifiez et corrigez les lignes détectées, en particulier celles marquées **À vérifier**, puis confirmez l'import. Le texte brut reconnu reste consultable dans l'aperçu.

Pour les PDF, seule la première page est convertie en image. Les traitements sont limités à 120 secondes.

## Limites connues

- Un scan flou, incliné, peu contrasté ou de faible résolution peut produire des erreurs de lecture.
- Les tableaux complexes, les colonnes serrées, les cellules fusionnées et les mises en page inhabituelles peuvent mélanger les champs.
- L'écriture manuscrite n'est pas prise en charge de manière fiable.
- Le parseur utilise des heuristiques pour repérer les matricules, les moyennes et les décisions. Il ne remplace pas la vérification humaine.
