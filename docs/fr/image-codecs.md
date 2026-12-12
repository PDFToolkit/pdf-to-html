# Plans d’image décodés et images portables pour le navigateur

[English](../image-codecs.md) · [Français](image-codecs.md)

Le lecteur source HTML utilise `ReadDocument::imageData()` pour les filtres
terminaux DCT, JPX et JBIG2. L’image immuable de Reader conserve la précision, le
signe, la grille, l’origine, le rôle alpha et les métadonnées de couleur de chaque
composante. `PortableImageReader` et `DecodedImagePng` interprètent le dictionnaire
PDF avant de construire la ressource navigateur. Décodage et rendu des couleurs
restent distincts : une image décodée n’est pas nécessairement représentable en
PNG. L’application peut injecter un `ImageCodecs\Decoder` de Reader dans
`DocumentReader` ; la disponibilité des codecs suit sa politique native/PHP.
La couche HTML n’acquiert aucun fichier, n’effectue aucune requête réseau et ne
lance aucun processus par elle-même.

## Interprétation PDF

ISO 32000-2:2020 §7.4.8, table 13 (page physique 64) définit `ColorTransform`
pour DCT et la priorité APP14. §7.4.9 (pages physiques 65–67), avec la table 87
(pages physiques 273–275), définit couleur, précision et opacité JPX :

- Largeur et hauteur PDF doivent correspondre à l’image décodée.
- `BitsPerComponent` est ignoré pour JPX : la précision vient des plans décodés.
- Un `ColorSpace` PDF explicite prime sur les informations de couleur JPX.
  Sans espace explicite, la couleur JPX est utilisée et `Decode` est ignoré,
  sauf pour les images pochoirs, qui nécessitent le renderer graphique explicite.
- Les profils ICC Gray/RGB sont conservés octet pour octet dans `iCCP`. Le `N`
  du stream de profil, ses plages par défaut, son en-tête et les bornes des tags
  sont validés. Ce contrôle de conteneur et de provenance ne certifie pas le profil.
- `SMaskInData=0` ignore le plan d’opacité JPX. Les valeurs 1 et 2 exigent un seul
  canal d’opacité associé à toutes les composantes, de type direct ou prémultiplié
  correspondant. La transparence JPX par clé de couleur est ignorée conformément au PDF.
- Les paires `Decode` identité et inversées sont prises en charge sur les plans
  de codec avec espace PDF explicite. Les autres mappings conservent le programme
  graphique source et nécessitent un renderer.

Le PNG conserve Gray1/2/4/8/16 et RGB8/16. Des profondeurs légales mélangées et
RGB1/2/4 sont étendues uniquement par normalisation entière exacte vers une
profondeur PNG commune. L’alpha exige PNG8 ou PNG16. Chaque échantillon reste
exactement représentable ; aucun plan n’est tronqué à huit bits. Une origine
commune non nulle est translatée sans déplacer les échantillons. Grilles distinctes,
plans signés, précisions non prises en charge, interprétations Indexed/CMYK/Lab/YCbCr,
énumérations RGB différentes de sRGB, plages ICC non standard et masques externes
nécessitent le renderer explicite. L’application conserve l’accès aux plans Reader.

L’alpha prémultiplié est retiré seulement si la division est exacte à la profondeur
PNG retenue. Les échantillons totalement transparents deviennent noirs transparents ;
leur couleur cachée ne contribue pas à l’affichage. Une division non entière produit
un diagnostic, sans ressource approximative. La normalisation entre profondeurs
prises en charge est également exacte. Travail par composante, buffers d’échantillons,
lignes PNG, compression, profil ICC et ressource finale consomment des budgets
cumulatifs propres au document.

## Conservation directe du JPEG

Le JPEG est conservé seulement si ses dimensions, composantes, précision huit bits
et interprétation navigateur correspondent au PDF. `ColorTransform=0` peut donc
imposer un PNG décodé même pour un JPEG ordinaire à trois composantes. APP14 prime
en PDF, mais la priorité JFIF du navigateur et les identifiants ASCII RGB peuvent
rendre la conservation directe incorrecte. Un segment APP14 peut porter des octets
d’application après ses douze octets définis, tels que des éditeurs d’images les
écrivent pour les fichiers progressifs : la transformation est lue à sa position
définie, comme le font les navigateurs et les décodeurs PDF. Un segment trop court
pour la contenir n’est jamais conservé directement.

Un navigateur applique un profil ICC embarqué et un bloc Exif, qui peut faire
pivoter l’image ; un processeur PDF ignore les deux, car le dictionnaire d’image
donne l’espace de couleur et la matrice de placement donne l’orientation. Lorsque
ce sont les seules différences, le JPEG est conservé sans eux : chaque segment
APP2 qui commence par `ICC_PROFILE` et chaque segment APP1 qui commence par la
signature Exif est écarté, où qu’il se trouve, et tous les autres octets sont
recopiés dans l’ordre. Les échantillons compressés sont ceux de la source, aucun
décodeur n’est nécessaire et le budget de ressources est imputé de la longueur
de la copie. Jusqu’à la version 0.9.0, une telle image était décodée et stockée
en PNG. Les chaînes de filtres et sources externes passent toujours par Reader.
L’encodage original reste dans `GraphicProgram`.

Un JPEG conservé n’est pas décodé : la conversion lit ses marqueurs, non ses
données compressées. Une altération de ces données n’est donc pas détectée ; le
navigateur la reçoit et affiche ce qu’il peut, sans diagnostic.

## Images non convertibles

Aucune image n’arrête la conversion de son document. Une image non convertie
garde ses dimensions logiques dans un élément graphique qui porte toujours son
`GraphicProgram` d’origine. Le [`ContentRenderer`](graphics.md) de l’application
peut rendre cet élément ; sinon le HTML reçoit un substitut dimensionné et un
diagnostic `image-placeholder`. Le type de l’élément graphique indique la raison :

| Type | Raison | Diagnostic source |
| --- | --- | --- |
| `unsupported-image` | La représentation exige une capacité absente de la voie native : masques, autres espaces de couleur ou précisions, codec indisponible, plans que PNG ne peut pas porter exactement. | Le message du codec pour les images DCT, JPX et JBIG2 ; le message d’image en ligne pour les images en ligne. |
| `unsupported-image-context` | `OC` ou `Alternates` choisissent l’image visible. | Le message d’image en ligne pour les seules images en ligne ; voir [graphiques](graphics.md). |
| `unsupported-image-data` | L’image n’a pas pu être lue : données ou dictionnaire d’image endommagés, limite du Reader ou d’un codec, ou budget cumulatif que l’image dépasserait. | `An image could not be read and is replaced by a placeholder: ` suivi de la raison. |

Jusqu’à la version 0.8.4, le dernier cas arrêtait toute la conversion par une
exception. Les échecs extérieurs à une image l’arrêtent toujours, par exemple
dans les flux de contenu, la structure ou l’authentification.

Les budgets restent cumulatifs et comptent le travail accompli. Une image à codec
est refusée avant son décodage lorsque ses échantillons ne tiennent pas dans le
reste du budget d’instructions. Ce premier compte retient un échantillon par
pixel, trois lorsque le dictionnaire d’image nomme `DeviceRGB`. Le contrôle
exact après décodage compte chaque canal et précède l’imputation des
échantillons ; une ressource trop grande est refusée avant d’être imputée. Le
contenu qui suit une image refusée est donc toujours converti. Le travail
antérieur reste imputé, tels les marqueurs parcourus dans un JPEG, et un budget
épuisé hors d’une image arrête toujours la conversion. Le Reader conserve les
décodages acceptés ; le lecteur HTML conserve aussi les décodages rejetés : une
image XObject peinte de nombreuses fois est décodée une fois par conversion,
qu’elle soit lisible ou non. Chaque diagnostic compte dans le budget de nœuds.

C’est la disposition de conversion indisponible de Deriving HTML from PDF 1.2
§4.4.3 (pages physiques 53–54), sans perte des plans ni revendication
d’équivalence complète des couleurs entre navigateurs. Un substitut n’établit pas
qu’une image est endommagée pour tout lecteur : examiner les diagnostics avant
publication.

## Validation indépendante

`DecodedImagePngTest` couvre promotion exacte de précision, priorité PDF/JPX,
métadonnées, alpha, bornes et compatibilité JPEG navigateur.
`JpegReuseReadingTest` suit un JPEG conservé sans son profil ICC ni son bloc
Exif à travers toute une conversion : aucun appel au décodeur, budget de
ressources, repli décodé et altération que la conservation ne détecte pas.
`ImageFailureReadingTest` couvre les images illisibles : rejets et limites du
décodeur, structure JPEG, échantillons et dictionnaires endommagés, chaque budget
qui refuse, peintures répétées et renderer explicite.
`tools/build_codec_images_fixture.py` assemble 28 vrais cas d’image avec pypdf.
Les sources JP2/J2K et échantillons attendus proviennent d’OpenJPEG 2.5.4 exécuté
indépendamment ; deux cas d’opacité prémultipliée supplémentaires sont produits
par Pillow/OpenJPEG avec `tools/build_codec_image_sources.py`.
`tools/validate_codec_images.py` contrôle qpdf, hashes source pypdf, HTML5,
échantillons PNG exacts, profil ICC complet et décodage Pillow. La comparaison
IDCT JPEG tolère un niveau d’échantillon, séparément des comparaisons exactes
JPX/PNG. Quatre cas exigent explicitement un rendu : division alpha non entière,
échantillons signés, précision 12 bits et grilles distinctes. Deux cas JPEG portent
un segment APP14 allongé de vingt-quatre octets d’application : l’un est conservé
directement, l’autre est décodé. Deux autres ajoutent aux mêmes données
compressées ce que seul un navigateur applique : un profil matriciel dont les
colorants rouge et bleu sont échangés, et une orientation Exif d’un quart de
tour. L’oracle retire ces deux segments par son propre parcours des marqueurs et
exige que le HTML porte exactement ces octets ; Pillow lit les mêmes échantillons
dans le flux PDF et dans le HTML, et LittleCMS confirme que le profil change les
couleurs. Dans Chromium et Firefox, le JPEG conservé s’affiche comme Pillow le
décode, alors que le flux PDF, chargé comme témoin, s’affiche avec des couleurs
échangées ou pivoté. Playwright désactive la gestion des couleurs de Firefox : le
harnais rétablit pour cette validation le réglage par défaut d’un Firefox publié,
`gfx.color_management.mode` 2. Un JPEG contient une table de Huffman qui déclare
plus de codes que son segment n’en contient : Pillow le refuse indépendamment, et
la conversion garde son substitut avec les vingt-sept autres cas.

```sh
python tools/build_codec_image_sources.py --check
python tools/build_codec_images_fixture.py --check
python tools/validate_codec_images.py --php php --export _build/codec-images --report _build/codec-images-validation.json
node tools/validate_codec_images.cjs _build/codec-images _build/codec-images-browser
```

L’oracle choisit explicitement le décodeur PHP optionnel ; installer le package
publié pour cette validation. `--bootstrap` est réservé au test d’un candidat
local, jamais aux dépendances de production. Le harness Chromium/Firefox bloque
le réseau et compare les pixels sur fond blanc. L’arrondi PNG16 vers canvas8 reste
séparé du contrôle exact des seize bits du fichier. Pour ICC, le PNG HTML doit
correspondre **exactement dans le même navigateur** à un PNG Pillow indépendant
portant les mêmes échantillons et le même profil. LittleCMS est mesuré séparément :
Firefox présente un écart allant jusqu’à 9/255 avec le profil Gray conservé, tandis
que profil et témoin dans le même navigateur sont exacts. L’identité des pixels
entre moteurs CMS n’est pas revendiquée.
