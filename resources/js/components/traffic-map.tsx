import 'leaflet/dist/leaflet.css';
import type { LatLngBoundsExpression } from 'leaflet';
import {
    CircleMarker,
    MapContainer,
    Popup,
    TileLayer,
    Tooltip,
} from 'react-leaflet';
import type { Incident } from '@/lib/traffic';
import { incidentColors } from '@/lib/traffic';

// Zonder rayon: heel Nederland.
const NETHERLANDS: LatLngBoundsExpression = [
    [50.75, 3.36],
    [53.56, 7.23],
];

type Props = {
    incidents: Incident[];
    // Per provincie [min lat, max lat, min lon, max lon].
    areas: [number, number, number, number][];
    details: (incident: Incident) => string;
};

/**
 * Kaart met de verkeersmeldingen in het rayon van de koerier. Een tik op een
 * stip laat zien wat er aan de hand is.
 */
export default function TrafficMap({ incidents, areas, details }: Props) {
    const bounds: LatLngBoundsExpression =
        areas.length > 0
            ? [
                  [
                      Math.min(...areas.map((a) => a[0])),
                      Math.min(...areas.map((a) => a[2])),
                  ],
                  [
                      Math.max(...areas.map((a) => a[1])),
                      Math.max(...areas.map((a) => a[3])),
                  ],
              ]
            : NETHERLANDS;

    return (
        // isolate: anders komt de kaart (z-index 400+) over het menu heen.
        <div className="isolate overflow-hidden rounded-xl border">
            <MapContainer
                bounds={bounds}
                scrollWheelZoom={false}
                className="h-72 w-full sm:h-96"
            >
                <TileLayer
                    attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> · verkeer: NDW'
                    url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                />
                {incidents.map((incident, i) => (
                    <CircleMarker
                        key={i}
                        center={[incident.lat, incident.lon]}
                        radius={9}
                        pathOptions={{
                            color: '#ffffff',
                            weight: 2,
                            fillColor: incidentColors[incident.type],
                            fillOpacity: 0.9,
                        }}
                    >
                        <Tooltip>{incident.type}</Tooltip>
                        <Popup>
                            <strong>{incident.type}</strong>
                            {incident.description !== incident.type && (
                                <>
                                    <br />
                                    {incident.description}
                                </>
                            )}
                            {details(incident) && (
                                <>
                                    <br />
                                    <span className="text-muted-foreground">
                                        {details(incident)}
                                    </span>
                                </>
                            )}
                        </Popup>
                    </CircleMarker>
                ))}
            </MapContainer>
        </div>
    );
}
