<div class="container">
{* {var_dump($slides)} *}
    <div id="lm-slider" class="swiper swiper-mon-slider">
        <div class="swiper-wrapper">

            {foreach from=$slides item=slide}


                {assign var="has_image_1" value=isset($slide.image_url_1) && $slide.image_url_1}
                {assign var="has_image_2" value=isset($slide.image_url_2) && $slide.image_url_2}
                {assign var="has_image_3" value=isset($slide.image_url_3) && $slide.image_url_3}

                {assign var="image_count" value=0}
                {if $has_image_1}
                    {assign var="image_count" value=$image_count + 1}
                {/if}
                {if $has_image_3}
                    {assign var="image_count" value=$image_count + 1}
                {/if}

                {* {print_r($image_count)} *}
                {if $image_count == 0}
                    {assign var="grid_class" value='--no-images'}
                {elseif $image_count == 2}
                    {assign var="grid_class" value='--two-images'}
                {elseif $has_image_1}
                    {* 1 seule image, c'est la première *}
                    {assign var="grid_class" value='--one-image-left'}
                {else}
                    {* 1 seule image, c'est la deuxième *}
                    {assign var="grid_class" value='--one-image-right'}
                {/if}

                <div class="swiper-slide custom-slide-design --align-left --content-bottom">
                    {if !$slide.cta_text && $slide.url}
                        <a href="{$slide.url|escape:'htmlall':'UTF-8'}" title="{$slide.title|escape:'htmlall':'UTF-8'}" style="color:{$slide.text_color|default:'#000000'|escape:'htmlall':'UTF-8'};">
                    {/if}
                    <article class="slide-grid-layout {$grid_class}"  style="color: {$slide.text_color|escape:'htmlall':'UTF-8'};">
                        {if $has_image_1}
                            <div class="slide-col slide-col-img--i">
                                <img src="{$slide.image_url_1|escape:'htmlall':'UTF-8'}"
                                    alt="{$slide.title|escape:'htmlall':'UTF-8'}"
                                    loading="eager"
                                    class="responsive-img">
                            </div>
                        {/if}

                        <div class="slide-col slide-col-description relative" style="background-color: {$slide.background_color|default:'#00aeea'|escape:'htmlall':'UTF-8'}">
                            {if $has_image_2}
                                <img src="{$slide.image_url_2|escape:'htmlall':'UTF-8'}"
                                    alt="{$slide.title|escape:'htmlall':'UTF-8'}"
                                    loading="eager"
                                    class="responsive-img"
                                    style="">
                            {/if}

                            <div class="description-wrap relative z-index-1">
                                {if isset($slide.badge) && $slide.badge}
                                    <strong class="badge">{$slide.badge|escape:'htmlall':'UTF-8'}</strong>
                                {/if}

                                <h1 class="slide-heading">{$slide.title|escape:'htmlall':'UTF-8'}</h1>

                                {if isset($slide.description) && $slide.description}
                                    <p class="slide-text">{$slide.description|escape:'htmlall':'UTF-8'}</p>
                                {/if}
                                {if isset($slide.cta_text) && $slide.cta_text && isset($slide.url) && {$slide.url} }
                                    <div class="buttons-wrap">
                                        <a href="{$slide.url|escape:'htmlall':'UTF-8'}" class="button button-primary" title="{$slide.cta_text|escape:'htmlall':'UTF-8'}" style="background-color:{$slide.cta_background_color|escape:'htmlall':'UTF-8'};color:{$slide.cta_color|escape:'htmlall':'UTF-8'}">
                                            {$slide.cta_text|default:'Découvrir nos offres'|escape:'htmlall':'UTF-8'}
                                        </a>
                                        {* <a class="slide-secondary-link" href="{$slide.url|escape:'htmlall':'UTF-8'}">
                                            {$slide.title|escape:'htmlall':'UTF-8'}
                                        </a> *}
                                    </div>
                                {/if}
                            </div>
                        </div>

                        {if $has_image_3}
                            <div class="slide-col slide-col-img--ii">
                                 <img src="{$slide.image_url_3|escape:'htmlall':'UTF-8'}"
                                     alt="{$slide.title|escape:'htmlall':'UTF-8'} (Image secondaire)"
                                     loading="eager"
                                     class="responsive-img">
                            </div>
                        {/if}

                    </article>
                    {if !$slide.cta_text && $slide.url}
                        </a>
                    {/if}
                </div>
            {/foreach}
        </div>
        <div class="swiper-pagination"></div>
        {* <div class="swiper-button-prev"></div> *}
        {* <div class="swiper-button-next"></div> *}
        {* <div class="swiper-scrollbar"></div> *}
    </div>
</div>
