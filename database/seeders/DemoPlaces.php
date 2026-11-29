<?php

namespace Database\Seeders;

/**
 * Sitios reales de la demo (#34, #191): [nombre, latitud, longitud]. En Barcelona,
 * por barrios; fuera, ciudades y estaciones para los viajes largos.
 */
class DemoPlaces
{
    public const ALL = [
        // Gràcia: alrededor de la zona de demo_ana (plaça del Sol)
        'sol' => ['Plaça del Sol, Gràcia', 41.40196, 2.15675],
        'virreina' => ['Plaça de la Virreina, Gràcia', 41.40360, 2.16000],
        'vila' => ['Plaça de la Vila de Gràcia', 41.40210, 2.15690],
        'bib-gracia' => ['Biblioteca Vila de Gràcia', 41.40120, 2.15560],
        'abaceria' => ["Mercat de l'Abaceria, Gràcia", 41.40270, 2.15860],
        'llibertat' => ['Mercat de la Llibertat, Gràcia', 41.39900, 2.15300],
        'jardinets' => ['Jardinets de Gràcia', 41.39730, 2.15940],
        'fuster' => ['Biblioteca Jaume Fuster, plaça Lesseps', 41.40690, 2.15080],
        'vicens' => ['Casa Vicens, Gràcia', 41.40350, 2.15080],
        'guell' => ['Parc Güell, Baixada de la Glòria', 41.41000, 2.15550],
        'putget' => ['Parc del Turó del Putget', 41.40750, 2.14400],
        'bunkers' => ['Búnquers del Carmel', 41.41920, 2.16170],
        // Eixample
        'batllo' => ['Passeig de Gràcia, frente a la Casa Batlló', 41.39170, 2.16490],
        'clinic' => ['Hospital Clínic, Eixample', 41.38950, 2.15200],
        'universitat' => ['Plaça de la Universitat', 41.38660, 2.16400],
        'catalunya' => ['Plaça de Catalunya', 41.38700, 2.17000],
        'sagrada' => ['Biblioteca Sagrada Família', 41.40470, 2.17710],
        'sant-pau' => ['Recinte de Sant Pau', 41.41140, 2.17450],
        'sant-antoni' => ['Mercat de Sant Antoni', 41.37860, 2.16200],
        'nord' => ['Estació del Nord, Barcelona', 41.39400, 2.18300],
        // Ciutat Vella
        'macba' => ['Plaça dels Àngels, MACBA', 41.38330, 2.16670],
        'boqueria' => ['Mercat de la Boqueria', 41.38170, 2.17160],
        'catedral' => ['Plaça Nova, frente a la Catedral', 41.38400, 2.17620],
        'ciutadella' => ['Parc de la Ciutadella, Barcelona', 41.38810, 2.18730],
        'franca' => ['Estació de França, Barcelona', 41.38420, 2.18440],
        'barceloneta' => ['Platja de la Barceloneta', 41.37840, 2.19250],
        // Sants, Montjuïc, Les Corts y Sarrià
        'sants' => ['Estació de Sants, Barcelona', 41.37920, 2.14000],
        'espanya-industrial' => ["Parc de l'Espanya Industrial", 41.37700, 2.14500],
        'miro' => ['Fundació Joan Miró, Montjuïc', 41.36860, 2.16000],
        'vil-amelia' => ['Jardins de Vil·la Amèlia, Sarrià', 41.39700, 2.13100],
        'cosmocaixa' => ['CosmoCaixa, Sarrià', 41.41340, 2.13160],
        'sarria' => ['Plaça de Sarrià', 41.39900, 2.12250],
        'pedralbes' => ['Monestir de Pedralbes', 41.39560, 2.11210],
        // Poblenou y Horta
        'rambla-poblenou' => ['Rambla del Poblenou', 41.39900, 2.20100],
        'bib-garcia-marquez' => ['Biblioteca Gabriel García Márquez, Sant Martí', 41.40970, 2.19160],
        'parc-poblenou' => ['Parc del Centre del Poblenou', 41.40500, 2.20200],
        'laberint' => ["Parc del Laberint d'Horta", 41.43930, 2.14620],
        // Ciudades (para las paradas de solo la ciudad) y estaciones lejanas
        'barcelona' => ['Barcelona', 41.38740, 2.16860],
        'badalona' => ['Badalona', 41.45000, 2.24740],
        'sabadell' => ['Sabadell', 41.54330, 2.10940],
        'terrassa' => ['Terrassa', 41.56330, 2.00890],
        'sitges' => ['Sitges', 41.23720, 1.80590],
        'girona' => ['Girona', 41.97940, 2.82140],
        'tarragona' => ['Tarragona', 41.11890, 1.24450],
        'lleida' => ['Lleida', 41.61760, 0.62000],
        'zaragoza' => ['Zaragoza', 41.64880, -0.88910],
        'atocha' => ['Estación de Atocha, Madrid', 40.40660, -3.68920],
        'valencia' => ['Estació del Nord, València', 39.46640, -0.37700],
        'perpignan' => ['Gare de Perpignan, Perpinyà', 42.69650, 2.87960],
        'gare-lyon' => ['Gare de Lyon, París', 48.84430, 2.37300],
    ];

    /** Zonas de la demo: persona → [sitio del centro, radio en metros, encendida] */
    public const ZONES = [
        'ana' => ['sol', 2500, true],
        'carla' => ['virreina', 500, true],
        'jordi' => ['catalunya', 10000, true],
        'pau' => ['rambla-poblenou', 2000, true],
        'marcos' => ['sol', 2500, false],
    ];
}
