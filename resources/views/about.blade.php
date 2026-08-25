<x-app-layout>
    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Page Header -->
            <div class="text-center mb-12">
                <h1 class="text-4xl sm:text-5xl font-extrabold text-gray-900 dark:text-white underline decoration-brand-blue underline-offset-8">
                    Sobre o NerdHub
                </h1>
            </div>

            <!-- Mission & Project Section -->
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8 sm:p-12 mb-16 border border-gray-100 dark:border-gray-700">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                    <div class="space-y-8">
                        <section>
                            <h2 class="text-2xl font-bold text-gray-900 dark:text-white border-b-2 border-brand-green pb-2 mb-4">
                                Nossa Missão
                            </h2>
                            <p class="text-base sm:text-lg text-gray-600 dark:text-gray-300 leading-relaxed">
                                Nossa missão é criar uma plataforma centralizada e colaborativa para os estudantes de Ciência da Computação da Estácio São Luís. O NerdHub nasceu da necessidade de um espaço unificado para compartilhar conhecimento, organizar materiais de estudo, divulgar eventos e fortalecer a comunidade acadêmica do nosso curso.
                            </p>
                        </section>

                        <section>
                            <h2 class="text-2xl font-bold text-gray-900 dark:text-white border-b-2 border-brand-green pb-2 mb-4">
                                O Projeto
                            </h2>
                            <p class="text-base sm:text-lg text-gray-600 dark:text-gray-300 leading-relaxed">
                                Este site é um projeto acadêmico desenvolvido como parte da grade curricular do curso. Ele representa a aplicação prática de conceitos de desenvolvimento web, design de interfaces e gestão de projetos, utilizando tecnologias modernas como PHP, Laravel, TailwindCSS e JavaScript.
                            </p>
                        </section>
                    </div>

                    <div class="flex justify-center">
                        <img 
                            src="{{ asset('images/sobre/Design sem nome (3).png') }}" 
                            alt="Equipe NerdHub ou Campus da Estácio" 
                            class="rounded-xl shadow-lg w-full max-w-md object-cover border border-gray-200 dark:border-gray-700"
                        >
                    </div>
                </div>
            </div>

            <!-- Developers Section -->
            <section>
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-gray-900 dark:text-white underline decoration-brand-green underline-offset-8">
                        Nossos Desenvolvedores
                    </h2>
                </div>

                @php
                    $developers = [
                        [
                            'name' => 'Bruno',
                            'photo' => 'images/sobre/bruno.jpg',
                            'roles' => ['Back-End Dev.', 'Suporte Back + Front'],
                            'instagram' => 'https://www.instagram.com/bruno_phf/',
                            'github' => 'https://github.com/BrunoPinheirofe',
                            'linkedin' => 'https://www.linkedin.com/in/brunopinheirofe/',
                        ],
                        [
                            'name' => 'Filipe',
                            'photo' => 'images/sobre/filipe.jpg',
                            'roles' => ['UI/UX Design', 'Front-End Dev.'],
                            'instagram' => 'https://www.instagram.com/filipenevesz/',
                            'github' => 'https://github.com/filipenevesz',
                            'linkedin' => null,
                        ],
                        [
                            'name' => 'Jhenefer',
                            'photo' => 'images/sobre/jheny.jpg',
                            'roles' => ['Back-End Dev.', 'Suporte Back + Front'],
                            'instagram' => 'https://www.instagram.com/jhenefersilvaamorim/',
                            'github' => 'https://github.com/jhnefer',
                            'linkedin' => 'https://www.linkedin.com/in/jhenefer-silva-amorim-7212171a8/',
                        ],
                        [
                            'name' => 'Gabriel',
                            'photo' => 'images/sobre/biel.jpg',
                            'roles' => ['Back-End Dev.'],
                            'instagram' => 'https://www.instagram.com/6abrie_l/',
                            'github' => 'https://github.com/6abrieljv',
                            'linkedin' => null,
                        ],
                        [
                            'name' => 'Nicacio',
                            'photo' => 'images/sobre/nicacio.jpg',
                            'roles' => ['UI/UX Design', 'Front-End Dev.'],
                            'instagram' => 'https://www.instagram.com/daviniccacio/',
                            'github' => 'https://github.com/daviniccacio',
                            'linkedin' => null,
                        ],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6 justify-center">
                    @foreach($developers as $dev)
                        <div class="bg-white dark:bg-gray-800 p-6 rounded-xl shadow-md hover:shadow-xl text-center flex flex-col items-center border border-gray-100 dark:border-gray-700 transition-transform duration-300 hover:-translate-y-1">
                            <img 
                                src="{{ asset($dev['photo']) }}" 
                                alt="Foto do Desenvolvedor {{ $dev['name'] }}" 
                                class="w-24 h-24 rounded-full mx-auto mb-4 object-cover border-2 border-brand-green"
                            >
                            <h3 class="text-xl font-bold text-gray-900 dark:text-white mb-2">
                                {{ $dev['name'] }}
                            </h3>

                            <!-- Social Icons -->
                            <div class="flex justify-center gap-3 my-2 text-gray-500 dark:text-gray-400">
                                @if($dev['instagram'])
                                    <a href="{{ $dev['instagram'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-pink-500 transition-colors" title="Instagram">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                                    </a>
                                @endif

                                @if($dev['github'])
                                    <a href="{{ $dev['github'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-gray-900 dark:hover:text-white transition-colors" title="GitHub">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.53 1.032 1.53 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844c.85.004 1.705.115 2.504.337 1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.019 10.019 0 0022 12.017C22 6.484 17.522 2 12 2z"/></svg>
                                    </a>
                                @endif

                                @if($dev['linkedin'])
                                    <a href="{{ $dev['linkedin'] }}" target="_blank" rel="noopener noreferrer" class="hover:text-blue-600 transition-colors" title="LinkedIn">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                                    </a>
                                @endif
                            </div>

                            <!-- Roles -->
                            <div class="mt-2 space-y-1">
                                @foreach($dev['roles'] as $role)
                                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                        {{ $role }}
                                    </p>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
