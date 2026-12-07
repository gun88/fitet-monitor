# Fitet Monitor

- **Contributors:** [gun88](https://profiles.wordpress.org/gun88/)
- **Tags:** tennistavolo, fitet, risultati, classifiche
- **Requires at least:** 6.7
- **Tested up to:** 6.7
- **Requires PHP:** 8.0
- **Stable tag:** 1.0.17
- **License:** GPLv2 or later
- **License URI:** https://www.gnu.org/licenses/gpl-2.0.html

Mostra società, squadre, giocatori, titoli e incontri FITeT nel sito WordPress.

## Descrizione

Fitet Monitor importa dati dal portale FITeT e dall'archivio FITeT e li salva nel database WordPress. I dati importati alimentano le pagine pubbliche dedicate a società, squadre, giocatori, titoli e incontri.

L'aggiornamento può avvenire direttamente dal server WordPress, attraverso un proxy configurato nell'admin oppure caricando un pacchetto ZIP creato dal programma Java incluso nel repository. La modalità offline serve quando l'hosting WordPress non riesce a raggiungere FITeT.

## Installazione

1. Installa lo ZIP del plugin da **Plugin → Aggiungi nuovo → Carica plugin**, oppure copia la cartella `fitet-monitor` in `wp-content/plugins/`.
2. Attiva **Fitet Monitor**.
3. Apri **Fitet Monitor** nell'admin e aggiungi la società cercandola per nome. Se la ricerca online non funziona, usa la configurazione manuale e inserisci codice, nome e provincia.
4. Aggiorna i dati della società. Se WordPress non raggiunge FITeT, segui la procedura di aggiornamento offline qui sotto.
5. Nella pagina di dettaglio della società puoi creare le pagine pubbliche, oppure inserire manualmente gli shortcode descritti più avanti.

Le versioni WordPress e PHP indicate sopra corrispondono all'ambiente su cui il plugin è stato verificato; non rappresentano una verifica di tutte le versioni precedenti.

## Aggiornamento dei dati

Nella tabella dell'admin puoi avviare separatamente l'aggiornamento della società, dei giocatori e dei campionati, oppure aggiornarli tutti. I campionati aggiornati con il comando ordinario riguardano la stagione più recente disponibile. La pagina di dettaglio della società offre anche il recupero della cronologia dei campionati.

Il campo **Auto Update** della società controlla gli aggiornamenti programmati:

* `DEFAULT`: aggiornamenti automatici giornalieri.
* `PAUSED`: sospende gli aggiornamenti automatici della società. Gli aggiornamenti manuali restano disponibili.

Gli aggiornamenti automatici utilizzano WP-Cron: la loro esecuzione dipende dal funzionamento dei cron del sito WordPress.

## Connessione FITeT e proxy

Nella sezione **Proxy FITeT** dell'admin puoi impostare l'indirizzo base di un proxy, per esempio `http://IP:PORTA/`. Salva l'indirizzo e usa **Test** per verificare separatamente il portale e l'archivio.

Quando il proxy è configurato, le richieste a `portale.fitet.org` usano la radice del proxy; quelle a `archivio.fitet.org` usano il percorso `/archivio/`. Il proxy deve quindi inoltrare entrambi i percorsi ai rispettivi server FITeT. Lascia il campo vuoto per usare la connessione diretta.

La configurazione del proxy riguarda le richieste effettuate dal plugin sul server WordPress. Non modifica i collegamenti FITeT aperti direttamente dal browser del visitatore.

## Aggiornamento offline con Java

Il programma Java è un progetto separato, non incluso nello ZIP del plugin. Nel workspace di sviluppo si trova in `../../../fitet-monitor-extractor/` rispetto alla radice di questo repository e richiede Java 21. Per compilarlo:

```
cd ../../../fitet-monitor-extractor
mvn package
```

Per aggiornare i dati:

1. Nell'admin apri **Fitet Monitor → Aggiornamento FITeT offline** e scarica `fitet-offline-list.txt`.
2. Su un computer che raggiunge FITeT, esegui:

```
java -jar target/fitet-monitor-extractor-1.0.0.jar fitet-offline-list.txt fitet-offline.zip
```

3. Nella stessa sezione dell'admin carica `fitet-offline.zip`, seleziona la società e scegli **Tutti i dati**, **Società**, **Giocatori** o **Campionati**.
4. Controlla il messaggio di esito. Se lo ZIP contiene più società, puoi caricarlo di nuovo scegliendo la società successiva.

Il programma scarica le risposte originali necessarie per l'ultima stagione, insieme ai dati dei giocatori. Durante l'importazione il plugin usa queste risposte e non contatta FITeT. Se manca una risposta, l'admin indica l'indirizzo mancante. Il limite dello ZIP caricato è 30 MB. La procedura offline è manuale e non sostituisce i cron programmati: se il server continua a non raggiungere FITeT, imposta **Auto Update** su `PAUSED` per le società interessate.

Il file ZIP contiene dati aggiornati al momento in cui viene creato. Per un aggiornamento successivo, genera un nuovo ZIP.

## Pagine pubbliche e shortcode

Gli shortcode disponibili sono:

* `[fitet-monitor-teams club="718"]` per squadre e classifiche.
* `[fitet-monitor-players club="718"]` per i giocatori. `mode="table"` mostra la tabella e `mode="caps"` le presenze.
* `[fitet-monitor-matches club="718"]` per il calendario e gli incontri.
* `[fitet-monitor-titles club="718"]` per i titoli.

Sostituisci `718` con il codice della tua società. Le pagine create dall'admin aggiungono anche gli ID delle pagine correlate agli shortcode, così i collegamenti tra giocatori, squadre e incontri funzionano correttamente.

La pagina del singolo giocatore usa il parametro `?player=`; quella del singolo incontro usa `?match=`. Mantieni questi parametri nell'URL: identificano il contenuto da mostrare.

## Visualizzazione degli incontri

Nella sezione **Visualizzazione incontri** puoi attivare **Mostra il referto FITeT in un iframe**. Con questa opzione il browser del visitatore carica il referto dal portale FITeT. Con l'opzione disattivata il plugin mostra il dettaglio nell'interfaccia del sito e può richiedere il referto dal server WordPress.

L'iframe richiede che il browser del visitatore possa raggiungere FITeT e che il portale consenta l'incorporamento della pagina.

## Problemi comuni

### L'aggiornamento online resta in attesa o fallisce

Usa **Test** nella sezione proxy per verificare la connessione. Se l'hosting non raggiunge FITeT, puoi usare il proxy oppure l'aggiornamento offline. Imposta **Auto Update** su `PAUSED` se vuoi evitare che i cron ripetano le chiamate non riuscite.

### Lo ZIP offline segnala un indirizzo mancante

Rigenera l'elenco dall'admin e crea un nuovo ZIP con il programma Java. Controlla che il download sia terminato senza errori e che il portale FITeT sia raggiungibile dal computer usato.

### Lo ZIP non viene caricato

Controlla il limite di caricamento configurato in WordPress e PHP, la dimensione massima di 30 MB prevista dall'importatore e i permessi di scrittura della cartella temporanea del server.

### Il dettaglio di un incontro non compare

Verifica che il calendario della stagione sia stato aggiornato e che il referto sia disponibile su FITeT. Se usi la modalità iframe, prova ad aprire il referto direttamente dal browser.

## Sviluppo

Il codice del plugin è in `src/`. `npm run build` crea lo ZIP installabile in `dist/fitet-monitor.zip` e genera il README Markdown da questo `readme.txt`. Per il downloader Java, vedi anche `fitet-monitor-extractor/README.md`.

## Changelog

### 1.0.17

* Documentazione aggiornata per configurazione, proxy e aggiornamento offline.

### 1.0.16

* Aggiunto il caricamento dei pacchetti FITeT creati dal downloader Java.
