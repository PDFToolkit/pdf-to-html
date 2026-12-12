# Versions et changements

[English](CHANGELOG.md) · [Français](CHANGELOG.fr.md)

## Non publié

## 0.10.0 - 2026-12-12

- Conserver un JPEG que seules des métadonnées appliquées par les navigateurs et ignorées par un processeur PDF séparent de son sens PDF. Chaque segment APP2 `ICC_PROFILE` et chaque segment APP1 Exif est écarté de la copie placée dans le HTML ; tous les autres octets sont recopiés dans l’ordre, aucun décodeur n’est nécessaire et le budget de ressources est imputé de la longueur de la copie. Jusqu’à la version 0.9.0, une telle image était décodée et stockée en PNG : les applications qui comparent les ressources doivent attendre `image/jpeg` pour ces images. Un JPEG conservé n’est pas décodé : une altération de ses données compressées n’est pas détectée pour ces images, et le navigateur la reçoit sans diagnostic. Les images dont les navigateurs lisent autrement la transformation de couleur ou la précision restent décodées. `JpegBrowserCompatibility::matches()` est remplacée par `reusable()`, qui retourne les octets à placer dans le HTML ou `null`.
- Refuser une image à codec `DeviceRGB` avant son décodage lorsque ses trois échantillons par pixel ne tiennent pas dans le reste du budget d’instructions. Jusqu’à la version 0.9.0, le premier compte retenait un échantillon par pixel : une telle image était décodée avant que le contrôle exact la refuse.
- Ajouter des cas JPEG produits indépendamment, porteurs d’un profil aux colorants rouge et bleu échangés et d’un quart de tour Exif, contrôlés avec qpdf, pypdf, Pillow, LittleCMS, Chromium et Firefox. Dans les deux navigateurs, les données conservées s’affichent comme le PDF les définit, alors que le flux PDF chargé comme témoin s’affiche à travers ses métadonnées. Documenter le contrat en français et en anglais.

## 0.9.0 - 2026-12-12

- Limiter à l’image l’effet d’une image illisible. Des données ou un dictionnaire d’image endommagés, une limite du Reader ou d’un codec et un budget cumulatif d’adaptation que l’image dépasserait produisent désormais le substitut dimensionné, le nouveau type d’élément graphique `unsupported-image-data` et un diagnostic `source-interpretation` qui en donne la raison ; le reste du document est converti. Jusqu’à la version 0.8.4, ces cas arrêtaient la conversion par une exception : les applications qui s’appuyaient sur elle doivent examiner les diagnostics. Les échecs extérieurs à une image arrêtent toujours la conversion.
- Refuser une image à codec avant son décodage lorsque ses échantillons ne tiennent pas dans le reste du budget d’instructions. Décoder une image XObject une seule fois par conversion, sur toutes les pages, même lorsque son décodage est rejeté.
- Conserver directement les données JPEG dont le segment Adobe APP14 porte des octets d’application après la transformation, tels que des éditeurs d’images les écrivent pour les fichiers progressifs. La transformation est lue à sa position définie ; les segments plus courts, les segments contradictoires et les conflits de priorité JFIF interdisent toujours la conservation directe.
- Exiger le Reader `^0.8.2`, qui lit ces segments, et valider avec `pdftoolkit/pdf-codecs` 0.1.2, première version dont le décodeur PHP les lit. Ajouter des cas JPEG à segment allongé et endommagé, produits indépendamment et contrôlés avec qpdf, pypdf, Pillow, Chromium et Firefox, et documenter le contrat des images en français et en anglais.

## 0.8.4 - 2026-11-09

- Mettre à jour la dépendance de développement verrouillée `symfony/filesystem` vers 7.4.23 pour corriger [GHSA-6prc-h956-hxjq](https://github.com/symfony/symfony/security/advisories/GHSA-6prc-h956-hxjq) dans l’outillage de style du code.
- Conserver le code de production, les API publiques, les exigences PHP et les versions et références de tous les autres packages verrouillés.

## 0.8.3 — 2026-11-02

- Utiliser le nom Composer canonique `pdftoolkit/pdf:^0.12.2` et les dépendances stables migrées. Conserver les namespaces PHP, API et comportements existants.
- Documenter la migration des exigences applicatives en français et en anglais ; conserver les anciennes versions et leurs preuves.

## 0.8.2 - 2026-11-02

- Accepter Reader 0.8 avec Reader 0.7 et valider la dérivation avec la dépendance publiée Reader 0.8.0.
- Documenter l’API distincte d’inspection PDF en lecture seule et l’onglet Structure de la démo. Les politiques de dérivation et la sortie HTML par défaut restent inchangées.

## 0.8.1 - 2026-10-29

- Conserver les liens vers les feuilles CSS filtrées associées aux éléments de structure lorsque la politique explicite de styles incorporés est activée. Appliquer les mêmes restrictions de relation et d’URL que dans l’en-tête ; scripts, imports et ressources distantes restent bloqués par défaut.
- Documenter séparément la règle normative du Supplement : les contenus marqués directs sont remplacés, tandis que les sous-structures sont conservées. Ajouter des contrôles natifs et navigateur des feuilles acceptées et refusées.

## 0.8.0 - 2026-10-29

- Maintenir les libellés des listes générées à côté des corps contenant des blocs, avec un CSS sans spécificité ; préserver les styles auteur, les paragraphes, les sous-listes et le retour à la ligne sur mobile.
- Ajouter une capacité explicite pour les feuilles de style embarquées, indépendante des scripts. Filtrer les règles `@supports`/`@media` imbriquées avec des limites cumulées d’octets, de jetons et de profondeur ; conserver l’ordre des déclarations de repli tout en rejetant imports, URL de ressources et CSS exécutable.
- Ajouter une politique optionnelle d’interopérabilité des Supplements HTML du catalogue pour les feuilles de style séparées des listes et équations LaTeX. Conserver le premier Supplement par défaut et signaler cette interprétation explicite dans les diagnostics.
- Conserver de vraies fixtures LuaLaTeX MathML SE reproductibles, avec et sans MathML associé, leurs sources et la provenance des octets. Vérifier la priorité de la structure, fractions, exposants, matrices et CSS associées avec des observations indépendantes dans Chromium/Firefox.
- Traiter l’issue #2 en reliant directement le PDF de l’éditeur depuis la documentation FR/EN, tout en conservant la copie inchangée du dépôt et son empreinte. Expliquer les politiques CSS et les limites de l’intégration aux navigateurs dans les deux langues.

## 0.7.0 - 2026-10-28

- Utiliser les plans image du Reader 0.7 pour le décodage optionnel JPEG, JPEG 2000 et JBIG2. Appliquer explicitement les priorités couleur PDF, Decode et SMaskInData ; conserver les profondeurs PNG exactes, les profils ICC Gray/RGB et l’alpha représentable. Confier les couleurs, grilles ou précisions non représentables au rendu graphique explicite.
- Conserver les octets JPEG seulement si les interprétations couleur du navigateur et du PDF concordent. Couvrir les conflits APP14/JFIF, ColorTransform, EXIF/ICC et les dimensions intrinsèques ; corriger les dimensions du dictionnaire de la fixture JPEG inline conservée.
- Préserver les échantillons Gray compactés et Gray/RGB 16 bits. Partager le délimiteur CCITT borné du Reader, couvrir le fax non compressé et les séparateurs ASCII inline EC3, puis protéger le tableau vide de filtres sous PHP 8.5.
- Ajouter des fixtures PDF/échantillons indépendantes, des contrôles exacts des échantillons et profils ICC, et des comparaisons Chromium/Firefox avec témoins couleur indépendants. Maintenir les guides FR/EN complets et les dépendances de développement stables des codecs optionnels.

## 0.6.0 - 2026-10-28

- Ajouter les objets explicites de validation liés à la source et un adaptateur à certificat épinglé vers le vérificateur du core. Exiger le jeton Contents physique exact et une révision signée complète ; distinguer `integrity-verified` de la confiance du certificat, de sa révocation et des permissions sur les changements ultérieurs. Présenter les explications dans des popovers HTML natifs sans activer les scripts PDF.
- Ajouter `ContentAppearanceRenderer`, sélectionner les streams ou états nommés d’apparence normal/appuyé/survol et ajuster leurs limites transformées au rectangle d’annotation. Appliquer les modes N/I/O/P/T en CSS en conservant la priorité des styles de l’auteur.
- Conserver la casse des propriétés CSS personnalisées et les noms Unicode légaux des UserProperties, neutraliser la spécificité des sélecteurs partagés de labels de liste et réparer les listes de description imbriquées orphelines sans inventer de terme ni dupliquer les identifiants.
- Conserver les propriétés combinées ou vides du contenu marqué, confier toute une opération d’affichage de texte au rendu de secours si son Unicode est incomplet et exclure les artefacts des programmes Form imbriqués.
- Lire les chaînes d’actions JavaScript bornées dans l’ordre source, lier les actions principales des widgets à leur activation et conserver l’ordre explicite des calculs AcroForm. Sélectionner les remplacements de scripts HTML associés avant de décoder les descendants ignorés.
- Compléter la matrice de toutes les clauses Deriving HTML 1.2 et les guides FR/EN avec preuves d’implémentation, adaptations HTML et responsabilités applicatives. Ajouter des oracles indépendants navigateur, apparences et signatures ; exiger leurs résultats sur le candidat exact avant publication. Les contraintes stables de dépendances restent inchangées.

## 0.5.1 - 2026-10-28

- Corriger l’[issue #1](https://github.com/PDFToolkit/pdf-to-html/issues/1) : ne pas projeter les `display:inline`/`display:block` automatiquement dérivés de Layout sur le MathML, y compris via des classes partagées. Conserver la mise en page mathématique native ; traduire Placement Block en `math[display="block"]` sans remplacer un display MathML explicite ni le CSS fourni par l’auteur.
- Documenter l’intégration propre au MathML des clauses 4.3.2.3, 4.3.7.1 et 4.3.7.6 de Deriving HTML 1.2, avec pages physiques exactes et versions FR/EN complètes. Conserver la compatibilité des appels de constructeurs et les contraintes de dépendances stables.
- Exiger la matrice PHP 8.3/8.4/8.5 du candidat exact et les contrôles MathML indépendants Chromium/Firefox avant publication. Les preuves navigateur concernent les cas de mise en page exercés, sans revendiquer un rendu MathML arbitraire ou une certification d’accessibilité.

## 0.5.0 - 2026-10-15

- Exiger le Reader publié `^0.6` pour la tokenisation générale corrigée, la politique structurelle PDF 2.0 explicite et les permissions historiques s3 normalisées ; conserver le mot CMS original dans le contrat d’authentification.
- Corriger la priorité des alias d’image inline, équilibrer séparément les sections de compatibilité et conserver les accolades dans les opérateurs généraux de contenu.
- Confier les images portant du contenu optionnel ou des alternatives au port de rendu explicite, en conservant dimensions, ressources sources et OCProperties ; les pixels bruts ne permettent pas de revendiquer l’image visible. Ajouter des comparaisons indépendantes pypdf/Poppler.
- Ajouter dix sources s3 balisées indépendantes et vérifier les voies natives/provider, masques HTML5, mauvaises identités, exigences d’intégrité et réutilisation du convertisseur.
- Accepter le core stable `^0.11` avec `^0.9 || ^0.10` ; actualiser le verrou de validation vers le core `0.11.0` publié, en conservant toutes les autres dépendances verrouillées et les exigences PHP. Maintenir la documentation FR/EN complète.

## 0.4.2 - 2026-10-15

- Accepter le core stable `^0.10` en conservant les séries précédemment prises en charge.
- Conserver le verrou de validation du core publié `0.9.1`, ainsi que toutes les versions et références des dépendances ; actualiser son empreinte avec Composer.
- Vérifier le module inchangé avec le candidat core 0.10 sous PHP 8.3, 8.4 et 8.5, avec une copie de validation isolée hors des manifestes de production.
- Conserver l’API publique, les limites et les exigences PHP ; actualiser la compatibilité documentée en français et en anglais.

## 0.4.1 - 2026-10-15

- Accepter le lecteur stable `^0.4.1 || ^0.5`, en conservant l’API HTML et la
  compatibilité avec le lecteur 0.4. L’authentification par clé publique du
  lecteur 0.5 transmet son masque effectif vérifié par le même contrat natif.
- Documenter le déchiffrement CMS explicite des destinataires, l’ordre obligatoire
  des octets de permissions, le bit 2, la politique MAC et les obligations du
  viewer en anglais et français.
- Ajouter des sources balisées à clé publique produites indépendamment par
  pyHanko et des contrôles HTML5 : permissions restreintes/complètes, deux
  emplacements MAC, mauvais certificats et réutilisation du convertisseur.
  Les certificats restent des identités de test, sans confiance revendiquée.

## 0.4.0 - 2026-10-15

- Ajouter la politique explicite d’intégrité à `PdfToHtml` ; la composition
  immuable du lecteur conserve l’exigence la plus forte avant adaptation.
- Faire recevoir cette politique à `AuthenticationProvider::authenticate()` et
  lui faire renvoyer `ReadDocument` pour les octets fournis exacts. Les deux voies
  refusent un MAC exigé absent et des permissions effectives retirées/élevées.
  Cette évolution du port public demande la migration décrite dans le guide bilingue.
- Intégrer le MAC PDF natif du lecteur 0.4/core 0.9, avec trois sources balisées
  indépendantes, contrôles adverses pyHanko/HTML5 et exemple à identifiants
  explicites. Le MAC source n’implique ni confiance dans une signature CMS ni
  authentification du HTML produit.
- Exiger le lecteur 0.4.1 avec son correctif d’identité terminale des objets
  chiffrés dans les chaînes physiques ; conserver des dépendances core stables.

## 0.3.2 — 2026-10-15

- Actualiser le verrouillage stable vers le core 0.8.1, qui ajoute des contrôles
  conservateurs des permissions historiques à son écriture incrémentale de
  documents signés. Le convertisseur HTML n’utilise aucune nouvelle API du core ;
  sa dépendance d’exécution compatible reste `^0.7.1 || ^0.8`.
- Actualiser la documentation de version en anglais et français et recommander
  le core 0.8.1 aux applications qui écrivent aussi des révisions incrémentales
  de documents signés.

## 0.3.1 — 2026-10-15

- Exiger pdf-reader 0.3.1, avec ses corrections de l’exemption de chiffrement des
  métadonnées du catalogue, de la résolution des Type indirects des fichiers
  incorporés et des filtres cryptographiques V4. Les métadonnées des pages et
  objets ne sont pas implicitement exemptées de déchiffrement.
- Actualiser le verrouillage stable vers reader 0.3.1 et core 0.8.0, en conservant
  le contrat d’exécution core 0.7.1/0.8 et le modèle de dérivation immuable.
- Mettre à jour l’installation, la couverture et l’authentification en anglais et
  français ; conserver les frontières explicites des mots de passe, permissions
  et mécanismes MAC/CMS non pris en charge.

## 0.3.0 — 2026-10-15

- Dépendance sur pdf-reader 0.3 publié ; core 0.7.1 ou 0.8 accepté. L’adaptation
  native transmet désormais `ReadDocument::permissions()` aux
  `AuthenticatedPermissions` immuables avec le véritable masque effectif
  utilisateur/propriétaire.
- Accepter un lecteur injecté configuré avec `StandardPasswordAuthentication`.
  Les identifiants déchiffrent la source balisée réelle avant dérivation ;
  l’accès propriétaire exporte `-4`, les restrictions utilisateur conservent le
  masque `/P` source. Les permissions appartiennent à un seul document.
  Refuser les modèles source personnalisés qui suppriment ou élèvent le masque
  natif vérifié.
- Décoder les pixels des images inline LZW acceptées via reader 0.3 ; la fixture
  indépendante d’origine fournit désormais les véritables pixels gris de son
  ancien cas de repli LZW. Vérifier indépendamment les échantillons PNG exacts.
- Conserver le port `AuthenticationProvider` distinct. Un mot de passe natif
  incorrect, gestionnaire non accepté ou échec d’adaptation n’y provoque aucune
  nouvelle tentative silencieuse. Aucune vérification CMS, de confiance des
  certificats ou de PDF MAC n’est revendiquée.
- Ajouter des fixtures qpdf réelles AES-128/R4 et AES-256/R6 et des contrôles
  indépendants qpdf/pypdf/HTML5 : object streams chiffrés générés à neuf, mots de
  passe incorrects, masques propriétaire/utilisateur et réutilisation du
  convertisseur. Exécution en PHP 8.3 à 8.5.
- Documenter authentification native, encodages explicites, capacités requises
  et application des permissions par le viewer, en français et en anglais.

## 0.2.1 — 2026-10-15

- Exporter les Form XObjects référencés directement comme de vrais XObjects
  isolés, avec leur clipping `/BBox` local, groupe de transparence `/Group` et
  contexte de contenu optionnel. Leurs instructions aplaties dans une page ne
  débordent plus d'une boîte cisaillée et ne modifient plus le mélange du groupe.
- Appliquer la matrice source du Form une seule fois et convertir séparément
  les viewports en coordonnées page avec l'objet immuable `PageTransform`,
  incluant rotation et `UserUnit`. Réutiliser cet objet pour la lecture native.
- Ajouter des fixtures OBJR Form indépendantes et des comparaisons Poppler pour
  le clipping, la transparence, la visibilité et les viewports transformés ;
  actualiser les guides dans les deux langues.

## 0.2.0 — 2026-10-15

- Requiert `pdftoolkit/pdf-reader` **0.2.3 ou ultérieur dans la branche 0.2.x**,
  avec son exception typée pour les entrées chiffrées et son interprétation
  bornée des images inline.
- Vérifie les associations inverses du ParentTree, l'appartenance aux pages,
  annotations et Forms, les identifiants binaires et les Headers des tableaux ;
  résout les cibles de navigation et d'en-têtes après la priorité des IDs HTML
  explicites.
- Sélectionne les remplacements ActualText et Alternative/Supplement applicables
  avant d'interpréter le contenu remplacé. Conserve l'original si la politique
  bloque le remplacement, le décodage différé et les budgets cumulatifs entre
  pages partagées, ressources et actions.
- Interprète les séquences URI/GoTo, les destinations structurelles et les
  espaces distincts Name/String des destinations nommées, avec validation
  explicite des graphes et des vues.
- Complète le repli Unicode par noms de glyphes Adobe pour les fontes simples,
  dont Symbol, ZapfDingbats, MacExpert, Differences et les noms à plusieurs
  scalaires. Conserve les programmes de fontes pour le rendu et diagnostique
  les correspondances indisponibles.
- Dérive les images inline avec frontières de codecs vérifiées et dimensions
  logiques ; ajoute le cadrage borné par mots de code CCITT. Une conversion de
  pixels indisponible conserve un espace réservé aux bonnes dimensions. Un
  codec de frontière supplémentaire nécessite un `InlineImageBoundaryProvider`
  explicite ; aucun `EI` n'est recherché arbitrairement dans les octets binaires.
- Conserve des `GraphicProgram` immuables et ajoute `GraphicPdfExporter` pour
  produire des PDF isolés d'une page avec le contenu sélectionné. Préserve
  ressources, transformations, clipping, avances de texte et appels partiels
  de Forms, en supprimant les dessins étrangers et artefacts. Conserve le groupe
  de transparence `/Group`, `/OCProperties`, la visibilité du contenu optionnel,
  le mode de rendu du texte `/Tr` hérité et la version PDF source. Les budgets de
  ressources, instructions, profondeur et octets sont cumulatifs.
- Ajoute `RasterContentRenderer` et la capacité explicite `GraphicsRasterizer`.
  L'application fournit son moteur ; la bibliothèque ne lance aucun processus
  implicitement. Le profil visuel demandé échoue si son moteur est indisponible.
- Implémente des sélections d'actions ResetForm/SubmitForm immuables : groupes,
  inclusion/exclusion, listes explicitement vides et valeurs PDF `/DV` par défaut.
  Les soumissions HTML acceptées respectent la sélection des champs et de leur
  export. Chaque opération demande son activation par `FormActionPolicy`,
  indépendamment d'ECMAScript PDF ; la sortie par défaut n'exécute ni ces actions
  ni les scripts source.
- Étend les contrôles du runtime propre au document pour validation, calcul,
  formatage et événements de page. Conserve les liaisons aux IDs finaux des
  widgets et isole les contrôles étrangers même lorsque leurs noms HTML sont
  identiques. Toutes les ressources de runtime/scripts retournées doivent être
  conservées avec le HTML ou leurs URL explicitement remappées.
- Place `PDF-Page-X` sur le vrai parent du contenu, y compris les widgets et
  remplacements multipages, et diagnostique les pages sans contenu conservé.
  Entoure le contenu de formulaire avec expansion d'un `abbr` en conservant les
  IDs des champs et les titres explicites ; empêche Placement de redéfinir les
  libellés de listes selon un autre contexte.
- Partage politique et limites de dérivation entre lecture native et sortie.
  Déclenche l'authentification uniquement sur l'exception du lecteur pour une
  entrée chiffrée vérifiée. Un `AuthenticationProvider` injecté fournit source
  authentifiée et permissions, dont le lecteur HTML doit assurer le respect.
- Conserve la référence originale à l'identique et ajoute le registre des
  exigences par clause, des guides bilingues sur politiques/graphiques et des
  exemples exécutables d'export de figure et de reset sûr. Étend les fixtures PDF
  indépendantes, analyses HTML5/pypdf, contrôles de pixels Poppler et scénarios
  Node pour les nouveaux comportements.

Règles natives, adaptations HTML documentées, politiques de sécurité et capacités
de l'application sont distinguées dans les [exigences](docs/fr/requirements.md)
et la [couverture](docs/fr/coverage.md). Rasterisation, authentification
cryptographique et codecs non pris en charge restent des frontières d'intégration
explicites. Cette version ne revendique ni acceptation de tout PDF, ni émulation
complète Acrobat/ISO 21757-1, ni reproduction exacte de la mise en page dans le
navigateur, ni certification automatique d'accessibilité.

## 0.1.2 — 2026-10-14

- Associe les libellés indirects d'un Form à leur widget en conservant la portée
  des Forms imbriqués et les labels HTML explicites.
- Repère les remplacements ActualText structurels avant d'interpréter les pages
  partagées ; conserve texte de remplacement, ancres et validation des graphes.
- Distingue les événements propres aux widgets partageant un champ, avec valeur
  et validation communes et budgets cumulatifs de scripts.
- Relie le runtime aux objets WidgetBinding immuables : les Forms imbriqués gardent
  leur identité et les contrôles HTML homonymes étrangers restent indépendants.
- Applique le titre d'expansion et le display par défaut de LBody avant les
  attributs HTML/CSS explicites, conformément à la section 4.3.7.1.
- Relie directement les deux README à la référence conservée et distingue les
  lacunes techniques restantes des politiques de sécurité et d'intégration.

## 0.1.1 — 2026-10-14

- Complète les métriques des polices simples et leurs descripteurs indirects,
  l'encodage explicite des glyphes Unicode et l'apparence du champ dans le PDF 2.0
  de test produit indépendamment.
- Renforce l'oracle PDF indépendant : il rejette les métriques manquantes et
  l'absence de ressources de police pour l'apparence AcroForm avant de vérifier
  le HTML dérivé.
- Conserve l'API de production et la sortie sémantique ; actualise l'identité du
  fixture et les preuves de couverture dans les deux langues.

## 0.1.0 — 2026-10-14

Première version publique suivant **Deriving HTML from PDF 1.2** de PDF Association.

- Objets source immuables et traitement propre au document, avec lecteur,
  interprétation, dérivation sémantique et propriété des sorties explicites.
- Structure et rôles qualifiés par namespace, propriétés, attributs/classes,
  alternatives textuelles, listes, tableaux, figures, liens, MathML et formulaires.
- Adaptateur borné de PDF balisés utilisant `pdftoolkit/pdf-reader` 0.2.1, avec
  correspondances Unicode incorporées, images acceptées, matrices et annotations.
- Fichiers associés Alternative/Supplement, validation HTML/CSS/URL,
  budgets cumulatifs, diagnostics et ressources explicites.
- Pont JavaScript optionnel champs/pages/document avec scripts externalisés ;
  fournisseurs injectables de rendu graphique/apparences et de source authentifiée.
- Référence originale de 74 pages conservée à l'identique hors archives Composer ;
  documentation anglais/français et exemple PDF vers HTML reproductible.

Validation : **192 tests / 592 assertions sur PHP 8.3, 8.4 et 8.5**, PHPStan niveau 8,
PSR-12 sur 78 fichiers PHP, contrôles Composer/plateforme stricts et audit des
dépendances. Des analyses pypdf/HTML5 indépendantes vérifient la fixture réelle,
la sortie et six cas sémantiques ; un harness Node borné vérifie le runtime optionnel.

Une entrée balisée exploitable est nécessaire. Cette version ne promet ni
conversion de tout PDF, ni reproduction de mise en page, ni émulation complète
Acrobat/ISO 21757-1, ni certification d'accessibilité. Rendu et authentification
cryptographique demandent des intégrations explicites de l'application. Voir la
[couverture](docs/fr/coverage.md) pour les limites exactes d'entrée, de
MathML/navigateur et de contenu actif.
