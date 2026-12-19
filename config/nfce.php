<?php

/*
| Consulta oficial do QR Code da NFC-e em cada estado (código do IBGE => [sigla, endereço]).
| O sistema só acessa estes endereços: o que vem escrito no QR Code nunca é aberto direto.
*/
return [
    'consultas' => [
        '11' => ['RO', 'http://www.nfce.sefin.ro.gov.br/consultanfce/consulta.jsp'],
        '12' => ['AC', 'http://www.sefaznet.ac.gov.br/nfce/qrcode'],
        '13' => ['AM', 'https://sistemas.sefaz.am.gov.br/nfceweb/consultarNFCe.jsp'],
        '14' => ['RR', 'https://www.sefaz.rr.gov.br/servlet/qrcode'],
        '15' => ['PA', 'https://appnfc.sefa.pa.gov.br/portal/view/consultas/nfce/nfceForm.seam'],
        '16' => ['AP', 'https://www.sefaz.ap.gov.br/nfce/nfcep.php'],
        '17' => ['TO', 'http://www.sefaz.to.gov.br/nfce/qrcode'],
        '21' => ['MA', 'http://www.nfce.sefaz.ma.gov.br/portal/consultarNFCe.jsp'],
        '22' => ['PI', 'http://www.sefaz.pi.gov.br/nfce/qrcode'],
        '23' => ['CE', 'http://nfce.sefaz.ce.gov.br/pages/ShowNFCe.html'],
        '24' => ['RN', 'http://nfce.set.rn.gov.br/consultarNFCe.aspx'],
        '25' => ['PB', 'http://www.sefaz.pb.gov.br/nfce'],
        '26' => ['PE', 'http://nfce.sefaz.pe.gov.br/nfce/consulta'],
        '27' => ['AL', 'http://nfce.sefaz.al.gov.br/QRCode/consultarNFCe.jsp'],
        '28' => ['SE', 'http://www.nfce.se.gov.br/nfce/qrcode'],
        '29' => ['BA', 'http://nfe.sefaz.ba.gov.br/servicos/nfce/qrcode.aspx'],
        '31' => ['MG', 'https://portalsped.fazenda.mg.gov.br/portalnfce/sistema/qrcode.xhtml'],
        '32' => ['ES', 'http://app.sefaz.es.gov.br/ConsultaNFCe/qrcode.aspx'],
        '33' => ['RJ', 'https://consultadfe.fazenda.rj.gov.br/consultaNFCe/QRCode'],
        '35' => ['SP', 'https://www.nfce.fazenda.sp.gov.br/qrcode'],
        '41' => ['PR', 'http://www.fazenda.pr.gov.br/nfce/qrcode'],
        '42' => ['SC', 'https://sat.sef.sc.gov.br/nfce/consulta'],
        '43' => ['RS', 'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx'],
        '50' => ['MS', 'http://www.dfe.ms.gov.br/nfce/qrcode'],
        '51' => ['MT', 'http://www.sefaz.mt.gov.br/nfce/consultanfce'],
        '52' => ['GO', 'https://nfeweb.sefaz.go.gov.br/nfeweb/sites/nfce/danfeNFCe'],
        '53' => ['DF', 'http://www.fazenda.df.gov.br/nfce/qrcode'],
    ],
];
