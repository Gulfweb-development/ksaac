{{-- Publication cover card (home marquee). $book: url, title, author, image, bg, width, height. --}}
@props(['book'])
<a href="{{ $book['url'] }}" class="book" style="color:inherit">
    <div class="cover" style="background:{{ $book['bg'] }};padding:0"><img class="fill-img" src="{{ $book['image'] }}" alt="{{ $book['alt'] }}" width="{{ $book['width'] }}" height="{{ $book['height'] }}" loading="lazy" decoding="async"></div>
    <div class="book-t">{{ $book['title'] }}</div>
    <div class="book-a">{{ $book['author'] }}</div>
</a>
