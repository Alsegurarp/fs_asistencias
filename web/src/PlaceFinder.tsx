import { useState } from 'react'
import { useMutation } from '@tanstack/react-query'
import { Box, Button, Link, Stack, TextField, Typography } from '@mui/material'
import { api } from './api'
import { color } from './design'
import { problemText } from './personnelData'
import { Note } from './ui'

export type Place = { label: string; latitude: number; longitude: number }

/**
 * Busca una dirección en OpenStreetMap y deja elegir el resultado. Se busca con
 * el botón o con Enter, nunca mientras se escribe: la política de su buscador
 * (Nominatim) no permite autocompletar.
 */
export function PlaceFinder({ disabled, onPick }: { disabled: boolean; onPick: (place: Place) => void }) {
  const [text, setText] = useState('')
  const [picked, setPicked] = useState('')
  const search = useMutation({ mutationFn: (query: string) => api<{ items: Place[] }>(`/places?text=${encodeURIComponent(query)}`) })
  const query = text.trim()
  const find = () => { if (query.length >= 3 && !search.isPending && !disabled) { setPicked(''); search.mutate(query) } }
  const places = search.data?.items

  return <Box role="search" aria-label="Buscar la dirección de la sede">
    <Stack direction="row" spacing={1} sx={{ alignItems: 'center' }}>
      <TextField name="address" label="Dirección" placeholder="Calle, número, colonia y ciudad" value={text} fullWidth disabled={disabled}
        onChange={event => setText(event.target.value)} slotProps={{ htmlInput: { maxLength: 200, enterKeyHint: 'search', autoComplete: 'off' } }}
        // Enter busca; sin esto mandaría el formulario de la sede.
        onKeyDown={event => { if (event.key === 'Enter') { event.preventDefault(); find() } }} />
      <Button variant="outlined" onClick={find} disabled={disabled || search.isPending || query.length < 3} sx={{ flex: 'none' }}>{search.isPending ? 'Buscando…' : 'Buscar'}</Button>
    </Stack>
    <Box role="status">
      {picked && <Typography sx={{ mt: 0.75, fontSize: 12.5, color: color.muted }}>Punto en: {picked}</Typography>}
      {!picked && places?.length === 0 && <Typography sx={{ mt: 0.75, fontSize: 13, color: color.muted }}>No encontramos esa dirección. Prueba sin el número, o coloca el punto en el mapa.</Typography>}
    </Box>
    {search.isError && <Box sx={{ mt: 1 }}><Note tone="error">{problemText(search.error, 'No se pudo buscar la dirección. Coloca el punto en el mapa.')}</Note></Box>}
    {!picked && !!places?.length && <>
      <Box component="ul" aria-label="Direcciones encontradas" sx={{ listStyle: 'none', m: 0, mt: 1, p: 0, border: `1px solid ${color.line}`, borderRadius: '14px', overflow: 'hidden', '& li + li': { borderTop: `1px solid ${color.line}` } }}>
        {places.map(place => <li key={`${place.latitude},${place.longitude},${place.label}`}>
          <Box component="button" type="button" disabled={disabled} onClick={() => { setPicked(place.label); onPick(place) }}
            sx={{ display: 'block', width: '100%', minHeight: 44, p: '10px 14px', border: 0, background: 'transparent', textAlign: 'left', font: 'inherit', fontSize: 13.5, color: color.ink, cursor: 'pointer', '&:hover': { background: color.page } }}>{place.label}</Box>
        </li>)}
      </Box>
      <Typography sx={{ mt: 0.5, fontSize: 12, color: color.muted }}>Direcciones de <Link href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer">© OpenStreetMap</Link></Typography>
    </>}
  </Box>
}
