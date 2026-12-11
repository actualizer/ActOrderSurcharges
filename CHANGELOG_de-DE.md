# 1.3.2

- Die Nachnahmegebühr und die Logistikpauschale werden jetzt als normale Shopware-Positionen angelegt statt als eigene Unterklassen, die Shopware ab der nächsten Hauptversion nicht mehr unterstützt. Mit früheren Versionen gespeicherte Warenkörbe funktionieren weiter und werden bei ihrer nächsten Berechnung umgestellt. Im Shop, in der Administration und in Bestellungen ändert sich nichts.
- Die Service-Definitionen sind von XML auf PHP umgestellt, weil Shopware 6.8 keine XML-Konfiguration mehr lädt.
- Getestet mit Shopware 6.7.17.0.

# 1.3.1

- Behoben: Unter Shopware 6.7.0 und 6.7.1 schlug jede Warenkorb-Berechnung fehl, weil eine verwendete Klasse erst ab 6.7.2.0 existiert.

# 1.3.0

- Die Logistikpauschale lässt sich als Prozentsatz vom Warenwert berechnen (Artikel abzüglich Rabatten und Gutscheinen, ohne Versandkosten), optional mit Mindest- und Höchstbetrag.
- Der Prozentsatz kann im Positionsnamen angezeigt werden, z. B. „Logistikpauschale (5 %)“.
- Bestehende Installationen behalten den festen Betrag; es ändert sich nichts, bis die Berechnungsart umgestellt wird.

# 1.2.9

- Getestet mit Shopware 6.7.16.0.
- Changelog auf Englisch und Deutsch ergänzt.

Frühere Versionen: siehe [Tags auf GitHub](https://github.com/actualizer/ActOrderSurcharges/tags).
