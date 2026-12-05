@extends('layout') @section('title', 'Gestion du livre') @section('content')<div class="reading panel">
    <h1>{{ $book->exists ? 'Modifier le livre' : 'Ajouter un livre' }}</h1>
    @if ($book->exists)
        <p>Référence : MUN-{{ $book->id }}</p>
    @endif
    <form method="post" enctype="multipart/form-data"
        action="{{ $book->exists ? route('admin.books.update', $book) : route('admin.books.store') }}">
        @csrf @if ($book->exists)
            @method('PUT')
        @endif
        <div class="form-grid">
            <x-field name="title" label="Titre" :value="$book->title" required /><x-field name="author" label="Auteur"
                :value="$book->author" required />
            <div class="field"><label for="category_id">Catégorie *</label><select id="category_id" name="category_id"
                    required>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $book->category_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('category_id')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div><x-field name="isbn" label="ISBN" :value="$book->isbn" /><x-field name="year"
                label="Année de publication" type="number" min="1" :max="now()->year"
                :value="$book->year" /><x-field name="quantity" label="Quantité totale d'exemplaires" type="number"
                min="0" :value="$book->exists ? $book->copies()->count() : 1" required /><x-field name="publisher" label="Éditeur"
                :value="$book->publisher" /><x-field name="pages" label="Nombre de pages" type="number" min="1"
                :value="$book->pages" />
        </div><x-field name="description" label="Description" type="textarea" :value="$book->description" /><x-field
            name="cover" label="Couverture (JPG, PNG, WebP · 2 Mo maximum)" type="file"
            accept="image/jpeg,image/png,image/webp" />
        <div class="row"><button>Enregistrer</button><a href="{{ route('admin.books.index') }}">Annuler</a></div>
    </form>
</div>@endsection
