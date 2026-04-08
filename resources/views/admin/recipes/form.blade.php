@extends('admin.layout')

@section('title', $editing ? 'Редактирование рецепта' : 'Создание рецепта')

@section('content')
    <h1 class="h4 mb-3">{{ $editing ? 'Редактирование рецепта' : 'Создание рецепта' }}</h1>
    @php
        $formPageRoute = $editing ? route('admin.recipes.edit', $recipe) : route('admin.recipes.create');
        $baseQuery = request()->query();
    @endphp

    <form method="post" action="{{ $editing ? route('admin.recipes.update', $recipe) : route('admin.recipes.store') }}">
        @csrf
        @if($editing)
            @method('put')
        @endif

        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Название</label>
                        <input class="form-control @error('title') is-invalid @enderror" name="title" value="{{ old('title', $recipe->title) }}" required maxlength="20">
                        @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Категория</label>
                        <select class="form-select @error('category_id') is-invalid @enderror" name="category_id" required>
                            <option value="">Выбрать</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" @selected((int)old('category_id', $recipe->category_id) === $category->id)>
                                    {{ $category->title }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Описание</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" name="description" rows="4" required>{{ old('description', $recipe->description) }}</textarea>
                        @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Время (мин.)</label>
                        <input type="number" class="form-control @error('cooking_time') is-invalid @enderror" name="cooking_time" value="{{ old('cooking_time', $recipe->cooking_time) }}" required min="1">
                        @error('cooking_time')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Сложность</label>
                        <select class="form-select @error('difficulty') is-invalid @enderror" name="difficulty" required>
                            @foreach(['easy' => 'Легко', 'medium' => 'Средне', 'hard' => 'Сложно'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('difficulty', $recipe->difficulty) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('difficulty')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Цена</label>
                        <input type="number" step="0.01" class="form-control @error('price') is-invalid @enderror" name="price" value="{{ old('price', $recipe->price ?? 0) }}" min="0">
                        @error('price')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_published" value="1" id="isPublished" @checked(old('is_published', $recipe->is_published))>
                            <label class="form-check-label" for="isPublished">Опубликован</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-3 @if($errors->has('ingredients') || $errors->has('ingredient_ids.*') || $errors->has('ingredient_amounts.*') || $errors->has('new_ingredient_titles.*') || $errors->has('new_ingredient_units.*') || $errors->has('new_ingredient_amounts.*')) border border-danger @endif">
            <div class="card-header fw-semibold">Ингредиенты (в форме рецепта)</div>
            <div class="card-body">
                <p class="text-muted small">Можно выбрать существующие и сразу добавить новые.</p>
                @error('ingredients')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                @error('ingredient_ids.*')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                @error('new_ingredient_titles.*')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                @error('new_ingredient_units.*')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror

                @php
                    $currentIngredients = old('ingredient_ids')
                        ? collect(old('ingredient_ids'))->map(fn($id, $i) => ['id' => $id, 'amount' => old('ingredient_amounts')[$i] ?? null])
                        : $recipe->ingredients->map(fn($ingredient) => ['id' => $ingredient->id, 'amount' => $ingredient->pivot->amount]);
                    while ($currentIngredients->count() < 3) {
                        $currentIngredients->push(['id' => null, 'amount' => null]);
                    }
                @endphp

                <div class="row g-2 mb-3">
                    @foreach($currentIngredients as $item)
                        <div class="col-md-8">
                            <select class="form-select" name="ingredient_ids[]">
                                <option value="">Выбрать ингредиент</option>
                                @foreach($ingredients as $ingredient)
                                    <option value="{{ $ingredient->id }}" @selected((int)$item['id'] === $ingredient->id)>
                                        {{ $ingredient->title }} ({{ $ingredient->unit }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input class="form-control" type="number" step="0.01" min="0" name="ingredient_amounts[]" placeholder="Количество" value="{{ $item['amount'] }}">
                        </div>
                    @endforeach
                </div>

                <h2 class="h6">Новые ингредиенты</h2>
                @php
                    $newTitles = old('new_ingredient_titles', []);
                    $newUnits = old('new_ingredient_units', []);
                    $newAmounts = old('new_ingredient_amounts', []);

                    $removeNewIngredientIndex = request()->has('remove_new_ingredient_index')
                        ? (int) request('remove_new_ingredient_index')
                        : null;

                    if ($removeNewIngredientIndex !== null) {
                        unset($newTitles[$removeNewIngredientIndex], $newUnits[$removeNewIngredientIndex], $newAmounts[$removeNewIngredientIndex]);
                        $newTitles = array_values($newTitles);
                        $newUnits = array_values($newUnits);
                        $newAmounts = array_values($newAmounts);
                    }

                    $newIngredientRows = max((int) request('new_ingredient_rows', 3), count($newTitles), 1);
                    while (count($newTitles) < $newIngredientRows) {
                        $newTitles[] = '';
                        $newUnits[] = '';
                        $newAmounts[] = '';
                    }
                @endphp
                @foreach($newTitles as $i => $value)
                    <div class="row g-2 mb-2">
                        <div class="col-md-5">
                            <input class="form-control" name="new_ingredient_titles[]" placeholder="Название" value="{{ $value }}">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="new_ingredient_units[]">
                                <option value="">Ед.</option>
                                @foreach(['шт', 'л', 'кг', 'мг', 'ст.л'] as $unit)
                                    <option value="{{ $unit }}" @selected(($newUnits[$i] ?? '') === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex gap-2">
                                <input class="form-control" type="number" step="0.01" min="0" name="new_ingredient_amounts[]" placeholder="Количество" value="{{ $newAmounts[$i] ?? '' }}">
                                @php
                                    $removeIngredientQuery = array_merge($baseQuery, [
                                        'new_ingredient_rows' => max(1, $newIngredientRows - 1),
                                        'remove_new_ingredient_index' => $i,
                                    ]);
                                @endphp
                                <a href="{{ $formPageRoute.'?'.http_build_query($removeIngredientQuery) }}" class="btn btn-outline-danger" title="Удалить строку">-</a>
                            </div>
                        </div>
                    </div>
                @endforeach
                @php
                    $addIngredientQuery = array_merge($baseQuery, [
                        'new_ingredient_rows' => $newIngredientRows + 1,
                    ]);
                    unset($addIngredientQuery['remove_new_ingredient_index']);
                @endphp
                <a href="{{ $formPageRoute.'?'.http_build_query($addIngredientQuery) }}" class="btn btn-sm btn-outline-primary">+ Добавить ингредиент</a>
            </div>
        </div>

        <div class="card shadow-sm mb-3 @if($errors->has('steps') || $errors->has('step_titles.*') || $errors->has('step_descriptions.*')) border border-danger @endif">
            <div class="card-header fw-semibold">Шаги (создание и редактирование)</div>
            <div class="card-body">
                @error('steps')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                @error('step_titles.*')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                @error('step_descriptions.*')
                <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                @php
                    $stepTitles = old('step_titles', $editing ? $recipe->steps->pluck('title')->all() : []);
                    $stepDescriptions = old('step_descriptions', $editing ? $recipe->steps->pluck('description')->all() : []);

                    $removeStepIndex = request()->has('remove_step_index')
                        ? (int) request('remove_step_index')
                        : null;
                    if ($removeStepIndex !== null) {
                        unset($stepTitles[$removeStepIndex], $stepDescriptions[$removeStepIndex]);
                        $stepTitles = array_values($stepTitles);
                        $stepDescriptions = array_values($stepDescriptions);
                    }

                    $stepRows = max((int) request('step_rows', 3), count($stepTitles), 1);
                    while (count($stepTitles) < $stepRows) {
                        $stepTitles[] = '';
                        $stepDescriptions[] = '';
                    }
                @endphp

                @foreach($stepTitles as $index => $stepTitle)
                    <div class="border rounded p-3 mb-3">
                        <div class="fw-semibold mb-2">Шаг {{ $index + 1 }}</div>
                        <div class="mb-2">
                            <input class="form-control" name="step_titles[]" placeholder="Название шага" value="{{ $stepTitle }}">
                        </div>
                        <textarea class="form-control" rows="3" name="step_descriptions[]" placeholder="Описание шага">{{ $stepDescriptions[$index] ?? '' }}</textarea>
                        @php
                            $removeStepQuery = array_merge($baseQuery, [
                                'step_rows' => max(1, $stepRows - 1),
                                'remove_step_index' => $index,
                            ]);
                        @endphp
                        <a href="{{ $formPageRoute.'?'.http_build_query($removeStepQuery) }}" class="btn btn-sm btn-outline-danger mt-2">Удалить шаг</a>
                    </div>
                @endforeach
                @php
                    $addStepQuery = array_merge($baseQuery, [
                        'step_rows' => $stepRows + 1,
                    ]);
                    unset($addStepQuery['remove_step_index']);
                @endphp
                <a href="{{ $formPageRoute.'?'.http_build_query($addStepQuery) }}" class="btn btn-sm btn-outline-primary">+ Добавить шаг</a>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-primary">{{ $editing ? 'Сохранить' : 'Создать' }}</button>
            <a href="{{ route('admin.recipes.index') }}" class="btn btn-outline-secondary">Назад</a>
        </div>
    </form>
@endsection
