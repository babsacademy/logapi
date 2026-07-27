@csrf
@if(isset($equipement)) @method('PUT') @endif
<div class="grid gap-5 md:grid-cols-2">
    <label class="field-label">Nom du matériel<input name="nom" value="{{ old('nom',$equipement->nom ?? '') }}" required class="field-control" placeholder="Ex. Caméra Sony FX6"></label>
    <label class="field-label">Catégorie<input name="categorie" value="{{ old('categorie',$equipement->categorie ?? '') }}" required class="field-control" placeholder="Ex. Caméras"></label>
    <label class="field-label">Numéro de série<input name="serial" value="{{ old('serial',$equipement->serial ?? '') }}" required class="field-control" placeholder="Ex. FX6-001"></label>
    <label class="field-label">Localisation<input name="localisation" value="{{ old('localisation',$equipement->localisation ?? '') }}" required class="field-control" placeholder="Ex. Studio A"></label>
    <label class="field-label">Valeur d’inventaire (FCFA)<input name="valeur" type="number" min="0" step="1" value="{{ old('valeur',$equipement->valeur ?? 0) }}" class="field-control" placeholder="Ex. 850000"></label>
    <div class="hidden md:block"></div>
    <label class="field-label md:col-span-2">Notes complémentaires<textarea name="notes" rows="4" class="field-control" placeholder="État, accessoires associés, informations utiles…">{{ old('notes',$equipement->notes ?? '') }}</textarea></label>
</div>
<div class="mt-7 flex flex-wrap gap-3"><button class="btn-primary">Enregistrer</button><a href="{{ isset($equipement) ? route('equipements.show',$equipement) : route('equipements.index') }}" class="btn-secondary">Annuler</a></div>
