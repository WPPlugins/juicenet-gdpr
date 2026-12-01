# JuiceNet GDPR – guida per i designer

Come adattare il banner dei cookie, il pulsante "Preferenze cookie", i riquadri dei contenuti bloccati e le pagine policy alla grafica del sito.

## Da dove partire

Nell'admin, alla voce **JuiceNet GDPR → Stile per i grafici**, ci sono tutte le variabili con il valore in uso e un **CSS di partenza** già compilato con i colori attuali, da copiare o scaricare e incollare nel CSS del tema. Tenete solo le righe che cambiate.

## Cosa si fa dall'admin e cosa dal tema

Dall'admin, nella pagina **JuiceNet GDPR**, si sceglie:

- **Colore** di sfondo del banner e dei pulsanti, con il selettore colore di WordPress. Il colore del testo (bianco o quasi nero) viene scelto in automatico per avere il contrasto migliore.
- **Colori del testo** (facoltativi): testo delle descrizioni, testo dei pulsanti, colore e testo dei pulsanti al passaggio del mouse. Se li lasciate vuoti restano automatici; se li scegliete, controllate il contrasto.
- **Layout** del banner: box, box largo, nuvola, barra.
- **Posizione** del banner. Con la barra contano solo "in alto" e "in basso".
- **Lato del pulsante "Preferenze cookie"**: in basso a sinistra o a destra.
- **Font**: quello del tema (predefinito) o quello di sistema.
- **Anteprima**: il pulsante "Anteprima del banner sul sito" apre il sito con il banner visibile anche se avete già scelto. Le scelte fatte in anteprima non finiscono nel registro dei consensi. Prima di aprirla, salvate le impostazioni.

Tutto il resto si fa dal **CSS del tema** (o del child theme), con le variabili `--jg-*`. Non serve `!important`: il plugin dichiara le variabili con `:where(:root)`, che non ha specificità. Qualsiasi regola del tema su `:root` o `html` vince, anche se viene caricata prima del CSS del plugin, e prevale anche sui colori scelti nell'admin.

```css
/* nel CSS del tema */
:root {
	--jg-bg: #0b1f33;
	--jg-text: #ffffff;
	--jg-btn-bg: #ffb400;
	--jg-btn-text: #111111;
	--jg-radius: 0;
	--jg-btn-radius: 2em;
}
```

Se cambiate lo sfondo dal tema, cambiate anche il colore del testo: il calcolo automatico del contrasto vale solo per i colori scelti nell'admin. Verificate il contrasto (almeno 4,5:1) con uno strumento come il controllo di accessibilità del browser.

## Banner e pannello delle preferenze

| Variabile | Predefinito | Uso |
|---|---|---|
| `--jg-bg` | colore dell'admin | sfondo del banner e del pannello |
| `--jg-text` | calcolato dall'admin | testo |
| `--jg-text-soft` | colore dell'admin o `var(--jg-text)` | descrizioni e testo secondario |
| `--jg-link` | `var(--jg-text)` | link nel testo (in grassetto, sottolineati al passaggio del mouse) |
| `--jg-btn-bg` | colore dell'admin | sfondo dei pulsanti |
| `--jg-btn-text` | colore dell'admin o calcolato | testo dei pulsanti |
| `--jg-btn-border` | `var(--jg-btn-bg)` | bordo dei pulsanti |
| `--jg-btn-hover-bg` / `--jg-btn-hover-text` | testo e sfondo invertiti (sfondo e testo si possono scegliere dall'admin) | pulsanti al passaggio del mouse |
| `--jg-toggle-on` | `var(--jg-btn-bg)` | interruttori delle categorie attivi |
| `--jg-focus` | `var(--jg-btn-bg)` | contorno di focus da tastiera |
| `--jg-radius` | `.5rem` | angoli del banner e del pannello |
| `--jg-btn-radius` | `.4rem` | angoli dei pulsanti |
| `--jg-font` | font di sistema | font, usato solo con "Font del banner: sistema" |
| `--jg-z` | `2147483647` | livello del banner sopra la pagina |

**Accetta**, **Rifiuta** e **Gestisci preferenze** hanno volutamente lo stesso stile: il Garante chiede che rifiutare non sia meno evidente di accettare. Non differenziateli.

Se lo sfondo del banner è scuro, il plugin aggiunge la classe `cc--darkmode` a `<html>`: la libreria usa i suoi colori scuri per i dettagli (interruttori, barra di scorrimento). I blocchi delle categorie e i separatori invece sono una velatura del colore del testo, quindi si adattano da soli a sfondi chiari e scuri. Se lo sfondo scuro lo impostate dal tema, aggiungete voi la classe con il filtro `juicenet_gdpr_html_classes` (vedi sotto).

Per dettagli che le variabili `--jg-*` non coprono, potete usare le variabili della libreria (`--cc-*`, elencate in `vendor/vanilla-cookieconsent/cookieconsent.css` e nella documentazione della libreria su cookieconsent.orestbida.com) su `#cc-main`, oppure le sue classi (`#cc-main .cm`, `.cm__title`, `.cm__btn`, `.pm`, ...).

## Pulsante "Preferenze cookie"

È un vero `<button class="jg-prefs-btn">`, raggiungibile da tastiera. È nascosto mentre il banner o il pannello sono aperti.

| Variabile | Predefinito | Uso |
|---|---|---|
| `--jg-prefs-size` | `48px` | diametro |
| `--jg-prefs-offset-x` | `16px` | distanza dal bordo sinistro o destro |
| `--jg-prefs-offset-y` | `16px` | distanza dal fondo |
| `--jg-prefs-bg` / `--jg-prefs-text` | colori del banner | sfondo e icona |

Per riaprire le preferenze da un link qualsiasi (per esempio nel footer del tema) basta l'attributo della libreria:

```html
<a href="#" data-cc="show-preferencesModal">Preferenze cookie</a>
```

## Riquadro dei contenuti bloccati

Compare al posto di video, mappe e altri contenuti finché il visitatore non li accetta (`<div class="jg-blocked">`). Per default si adatta al tema: sfondo e bordo derivano dal colore del testo (`currentColor`).

| Variabile | Predefinito |
|---|---|
| `--jg-ph-bg` | 6% del colore del testo |
| `--jg-ph-text` | `inherit` |
| `--jg-ph-border` | `1px dashed` al 40% del colore del testo |
| `--jg-ph-radius` | `6px` |
| `--jg-ph-min-height` | `150px` |

## Pagine policy

Il testo della privacy e della cookie policy usa font, colori e dimensioni del tema (`#juice_policy`).

| Variabile | Predefinito | Uso |
|---|---|---|
| `--jg-policy-line` | 20% del colore del testo | bordi delle tabelle |
| `--jg-policy-soft` | 5% del colore del testo | sfondo delle intestazioni delle tabelle |
| `--jg-policy-h2-scale` | `.8` | titoli di sezione rispetto agli H2 del tema (`1` = uguali) |
| `--jg-policy-table-size` | `.92em` | dimensione del testo delle tabelle |
| `--jg-policy-space-bottom` | `3em` | spazio tra la fine della policy e il footer del sito |

## Per gli sviluppatori

- **Fogli di stile:**
  - `juicenet-gdpr-cookieconsent` (libreria) e `juicenet-gdpr` (plugin), su tutte le pagine quando il banner è attivo;
  - `juicenet-gdpr-policy-theme`, solo sulle pagine policy.

  Si possono sostituire con `wp_dequeue_style()` nel tema (priorità `wp_enqueue_scripts` > 10).
- **Filtro `juicenet_gdpr_banner_gui`:** opzioni grafiche della libreria (`consentModal` / `preferencesModal`: `layout`, `position`, `flipButtons`, ...). Lasciate `equalWeightButtons: true`.
- **Filtro `juicenet_gdpr_html_classes`:** classi aggiunte a `<html>` (`cc--darkmode`, `jg-font-theme`, `jg-prefs-right`).

```php
// functions.php del tema: banner sempre con lo schema scuro della libreria
add_filter( 'juicenet_gdpr_html_classes', function ( $classes ) {
	$classes[] = 'cc--darkmode';
	return array_unique( $classes );
} );
```
